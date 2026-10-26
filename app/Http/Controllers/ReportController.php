<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Manuscript;
use App\Models\User;
use App\Support\AcademicYear;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Basic report generation:
 *   - Publication Report        (publication_director, eic, author)
 *   - Reviewer Activity Report  (publication_director, eic, reviewer)
 *
 * Each report is built once as plain row arrays and rendered either on screen
 * or as a PDF (?format=pdf). Role middleware gates the routes; the *Scope()
 * methods below limit what each role is allowed to see.
 */
class ReportController extends Controller
{
    private const COMPLETED_STATUSES = ['completed', 'review_submitted'];

    private const STATUS_LABELS = [
        'invited'          => 'Invited',
        'in_progress'      => 'In Progress',
        'review_submitted' => 'Completed',
        'completed'        => 'Completed',
        'declined'         => 'Declined',
        'cancelled'        => 'Cancelled',
    ];

    /* ------------------------------------------------------------------ */
    /*  Landing page                                                       */
    /* ------------------------------------------------------------------ */

    public function index(Request $request)
    {
        $user = $request->user();
        $isStaff = $user->hasAnyRole(['publication_director', 'eic']);
        $reports = [];

        if ($user->hasAnyRole(['publication_director', 'eic', 'author'])) {
            $reports[] = [
                'route'       => 'reports.publications',
                'title'       => $isStaff ? 'Publication Report' : 'My Publications',
                'description' => $isStaff
                    ? 'Published manuscripts by month, date range or academic year.'
                    : 'Your published manuscripts, with links to your certificates.',
            ];
        }

        if ($user->hasAnyRole(['publication_director', 'eic', 'reviewer'])) {
            $reports[] = [
                'route'       => 'reports.reviewer-activity',
                'title'       => $isStaff ? 'Reviewer Activity Report' : 'My Review Activity',
                'description' => $isStaff
                    ? 'Manuscripts reviewed by a reviewer, with dates, status and recommendation.'
                    : 'The manuscripts you have reviewed. Useful as a review portfolio.',
            ];
        }

        abort_if(empty($reports), 403);

        // Authors and reviewers only have one report: skip the landing page.
        if (count($reports) === 1) {
            return redirect()->route($reports[0]['route']);
        }

        return view('reports.index', compact('reports'));
    }

    /* ------------------------------------------------------------------ */
    /*  Publication Report                                                 */
    /* ------------------------------------------------------------------ */

    public function publications(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['publication_director', 'eic', 'author']), 403);

        $isAuthorView = ! $user->hasAnyRole(['publication_director', 'eic']);

        $filters = $this->validateFilters($request);
        [$from, $to] = $this->resolveRange($filters);

        $availableColumns = $this->publicationColumns($isAuthorView);
        $columns = $this->resolveColumns($filters, $availableColumns);

        $base = $this->publishedScope($user);

        $query = (clone $base)
            ->with(['journal', 'user', 'coAuthors'])
            ->when($from, fn ($q) => $q->whereDate('published_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('published_at', '<=', $to))
            ->when($filters['journal_id'] ?? null, fn ($q, $id) => $q->where('journal_id', $id))
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $mapRow = fn (Manuscript $m) => $this->publicationRow($m, $isAuthorView);

        $journalOptions = Journal::whereIn('id', (clone $base)->select('journal_id'))
            ->orderBy('title')->get(['id', 'title']);

        $data = [
            'title'          => $isAuthorView ? 'My Publications' : 'Publication Report',
            'filters'        => $filters,
            'filterSummary'  => $this->filterSummary($filters, $from, $to, [
                'Journal' => $journalOptions->firstWhere('id', (int) ($filters['journal_id'] ?? 0))?->title,
            ]),
            'total'          => (clone $query)->count(),
            'isAuthorView'   => $isAuthorView,
            'columns'          => $columns,
            'availableColumns' => $availableColumns,
            'selectedKeys'     => array_keys($columns),
            'journalOptions' => $journalOptions,
            'academicYears'  => AcademicYear::options((clone $base)->min('published_at')),
            'generatedBy'    => $this->fullName($user->first_name, $user->middle_initial, $user->last_name),
            'generatedAt'    => now()->format('M d, Y h:i A'),
        ];

        if ($request->query('format') === 'pdf') {
            // The certificate link only works inside the logged-in app, so it never goes in the PDF.
            $pdfColumns = array_diff_key($columns, ['certificate' => true])
                ?: array_diff_key($availableColumns, ['certificate' => true]);

            $data['columns'] = $pdfColumns;
            $data['rows'] = $query->get()->map($mapRow);

            $ordered = (clone $query)->reorder();
            $perJournal = (clone $ordered)
                ->select('journal_id', DB::raw('COUNT(*) as total'))
                ->groupBy('journal_id')
                ->get();
            $journalTitles = Journal::whereIn('id', $perJournal->pluck('journal_id')->filter())->pluck('title', 'id');

            $data += $this->reportHeader(
                $user, 'PUB', $filters, $from, $to,
                (clone $ordered)->min('published_at'),
                (clone $ordered)->max('published_at'),
                $isAuthorView ? 'Published manuscripts of the author' : 'Published manuscripts'
            );
            $data['summary'] = [
                'Total Published'   => $data['total'],
                'Journals Covered'  => $perJournal->count(),
                'First Publication' => $this->shortDate((clone $ordered)->min('published_at')),
                'Latest Publication' => $this->shortDate((clone $ordered)->max('published_at')),
            ];
            $data['breakdownTitle'] = 'Published per Journal';
            $data['breakdown'] = $perJournal
                ->map(fn ($r) => [
                    'label' => $journalTitles[$r->journal_id] ?? 'Unassigned journal',
                    'count' => (int) $r->total,
                ])
                ->sortByDesc('count')->values()->all();

            return Pdf::loadView('reports.pdf.publications', $data)
                ->setPaper('a4', 'landscape')
                ->download('publication-report-' . now()->format('Ymd-His') . '.pdf');
        }

        $data['rows'] = $query->paginate(config('reports.per_page', 25))
            ->withQueryString()
            ->through($mapRow);

        return view('reports.publications', $data);
    }

    /** Published = publication stage AND a published_at date (same rule as CertificateController). */
    private function publishedScope(User $user)
    {
        $query = Manuscript::query()
            ->where('stage', 'publication')
            ->whereNotNull('published_at');

        if ($user->hasRole('publication_director')) {
            return $query;
        }

        if ($user->hasRole('eic')) {
            return $query->whereIn('journal_id', $user->journalsAsEic()->pluck('id'));
        }

        // author: only manuscripts they submitted
        return $query->where('user_id', $user->id);
    }

    private function publicationRow(Manuscript $m, bool $withCertificate): array
    {
        $volumeIssue = collect([
            $m->volume ? 'Vol. ' . $m->volume : null,
            $m->issue_number ? 'No. ' . $m->issue_number : null,
        ])->filter()->implode(', ');

        $author = $m->user
            ? $this->fullName($m->user->first_name, $m->user->middle_initial, $m->user->last_name)
            : '—';

        return [
            'reference_no'    => $m->reference_no ?: '—',
            'title'           => $m->title,
            'author'          => $author,
            'co_authors'      => $m->coAuthors->pluck('name')->filter()->implode(', ') ?: '—',
            'journal'         => $m->journal?->title ?? '—',
            'volume_issue'    => $volumeIssue ?: '—',
            'doi'             => $m->doi ?: '—',
            'published_at'    => Carbon::parse($m->published_at)->format('M d, Y'),
            'certificate_url' => $withCertificate ? route('manuscripts.certificate', $m) : null,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Reviewer Activity Report                                           */
    /* ------------------------------------------------------------------ */

    public function reviewerActivity(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['publication_director', 'eic', 'reviewer']), 403);

        $isStaffView = $user->hasAnyRole(['publication_director', 'eic']);

        $filters = $this->validateFilters($request, [
            'reviewer_id' => 'nullable|integer',
            'status'      => 'nullable|in:invited,in_progress,completed,declined,cancelled',
        ]);
        [$from, $to] = $this->resolveRange($filters);

        $availableColumns = $this->reviewColumns($isStaffView);
        $columns = $this->resolveColumns($filters, $availableColumns);

        $base = $this->reviewActivityScope($user);

        $filtered = (clone $base)
            // A reviewer can only ever see their own rows, whatever is in the URL.
            ->when($isStaffView && ($filters['reviewer_id'] ?? null), fn ($q, $id) => $q->where('mr.reviewer_id', $id))
            ->when($from, fn ($q) => $q->whereDate('mr.date_invited', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('mr.date_invited', '<=', $to))
            ->when($filters['journal_id'] ?? null, fn ($q, $id) => $q->where('m.journal_id', $id))
            ->when($filters['status'] ?? null, function ($q, $status) {
                return $status === 'completed'
                    ? $q->whereIn('mr.status', self::COMPLETED_STATUSES)
                    : $q->where('mr.status', $status);
            });

        $query = (clone $filtered)
            ->select([
                'mr.manuscript_id', 'mr.round', 'mr.review_type', 'mr.status',
                'mr.date_invited', 'mr.response_date', 'mr.review_due_date', 'mr.completed_at',
                'u.first_name', 'u.middle_initial', 'u.last_name',
                'm.reference_no', 'm.title',
                'j.title as journal_title',
                'r.recommendation', 'r.is_submitted', 'r.updated_at as review_updated_at',
            ])
            ->orderByDesc('mr.date_invited')
            ->orderByDesc('mr.manuscript_id');

        $mapRow = fn ($row) => $this->reviewRow($row);

        $journalOptions = Journal::whereIn('id', (clone $base)->select('m.journal_id'))
            ->orderBy('title')->get(['id', 'title']);

        $reviewerOptions = $isStaffView
            ? User::whereIn('id', (clone $base)->select('mr.reviewer_id'))
                ->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'first_name', 'middle_initial', 'last_name'])
                ->map(fn ($u) => [
                    'id'   => $u->id,
                    'name' => $this->fullName($u->first_name, $u->middle_initial, $u->last_name),
                ])
            : collect();

        $selectedReviewer = $isStaffView
            ? ($reviewerOptions->firstWhere('id', (int) ($filters['reviewer_id'] ?? 0))['name'] ?? null)
            : $this->fullName($user->first_name, $user->middle_initial, $user->last_name);

        $data = [
            'title'           => $isStaffView ? 'Reviewer Activity Report' : 'My Review Activity',
            'filters'         => $filters,
            'filterSummary'   => $this->filterSummary($filters, $from, $to, [
                'Reviewer' => $selectedReviewer,
                'Journal'  => $journalOptions->firstWhere('id', (int) ($filters['journal_id'] ?? 0))?->title,
                'Status'   => ! empty($filters['status']) ? self::STATUS_LABELS[$filters['status']] : null,
            ]),
            'totalRows'       => (clone $filtered)->count(),
            'totalCompleted'  => (clone $filtered)->whereIn('mr.status', self::COMPLETED_STATUSES)->count(),
            'isStaffView'     => $isStaffView,
            'columns'          => $columns,
            'availableColumns' => $availableColumns,
            'selectedKeys'     => array_keys($columns),
            'journalOptions'  => $journalOptions,
            'reviewerOptions' => $reviewerOptions,
            'academicYears'   => AcademicYear::options((clone $base)->min('mr.date_invited')),
            'generatedBy'     => $this->fullName($user->first_name, $user->middle_initial, $user->last_name),
            'generatedAt'     => now()->format('M d, Y h:i A'),
        ];

        if ($request->query('format') === 'pdf') {
            $data['rows'] = $query->get()->map($mapRow);

            $byStatus = (clone $filtered)->reorder()
                ->select('mr.status', DB::raw('COUNT(*) as total'))
                ->groupBy('mr.status')
                ->pluck('total', 'status');
            $statusCounts = [];
            foreach ($byStatus as $status => $count) {
                $label = self::STATUS_LABELS[$status] ?? Str::headline((string) $status);
                $statusCounts[$label] = ($statusCounts[$label] ?? 0) + (int) $count;
            }

            $data += $this->reportHeader(
                $user, 'REV', $filters, $from, $to,
                (clone $filtered)->min('mr.date_invited'),
                (clone $filtered)->max('mr.date_invited'),
                'Review assignments by date invited'
            );
            $data['summary'] = [
                'Total Assignments' => $data['totalRows'],
                'Reviews Completed' => $data['totalCompleted'],
                'Reviewers'         => (clone $filtered)->distinct()->count('mr.reviewer_id'),
                'Manuscripts'       => (clone $filtered)->distinct()->count('mr.manuscript_id'),
            ];
            $data['breakdownTitle'] = 'Assignments by Status';
            $data['breakdown'] = collect($statusCounts)
                ->map(fn ($count, $label) => ['label' => $label, 'count' => $count])
                ->sortByDesc('count')->values()->all();

            return Pdf::loadView('reports.pdf.reviewer-activity', $data)
                ->setPaper('a4', 'landscape')
                ->download('reviewer-activity-report-' . now()->format('Ymd-His') . '.pdf');
        }

        $data['rows'] = $query->paginate(config('reports.per_page', 25))
            ->withQueryString()
            ->through($mapRow);

        return view('reports.reviewer-activity', $data);
    }

    /**
     * One row per reviewer assignment (manuscript + reviewer + round). The
     * reviews table is joined on round too, otherwise a reviewer with two
     * rounds on the same manuscript would produce duplicated rows.
     * Soft-deleted reviewers stay in the report (plain DB joins ignore deleted_at).
     */
    private function reviewActivityScope(User $user)
    {
        $query = DB::table('manuscript_reviewer as mr')
            ->join('manuscripts as m', 'm.id', '=', 'mr.manuscript_id')
            ->join('users as u', 'u.id', '=', 'mr.reviewer_id')
            ->leftJoin('journals as j', 'j.id', '=', 'm.journal_id')
            ->leftJoin('reviews as r', function ($join) {
                $join->on('r.manuscript_id', '=', 'mr.manuscript_id')
                    ->on('r.reviewer_id', '=', 'mr.reviewer_id')
                    ->on('r.round', '=', 'mr.round');
            });

        if ($user->hasRole('publication_director')) {
            return $query;
        }

        if ($user->hasRole('eic')) {
            return $query->whereIn('m.journal_id', $user->journalsAsEic()->pluck('id'));
        }

        // reviewer: only their own assignments
        return $query->where('mr.reviewer_id', $user->id);
    }

    private function reviewRow(object $row): array
    {
        $isDone = in_array($row->status, self::COMPLETED_STATUSES, true);

        // Prefer the pivot's completed_at; fall back to when the review was submitted.
        $completed = $row->completed_at
            ?: ($isDone && $row->is_submitted ? $row->review_updated_at : null);

        return [
            'reviewer'       => $this->fullName($row->first_name, $row->middle_initial, $row->last_name),
            'reference_no'   => $row->reference_no ?: '—',
            'title'          => $row->title,
            'journal'        => $row->journal_title ?? '—',
            'round'          => $row->round,
            'review_type'    => $row->review_type ? Str::headline($row->review_type) : '—',
            'date_invited'   => $this->shortDate($row->date_invited),
            'date_responded' => $this->shortDate($row->response_date),
            'due_date'       => $this->shortDate($row->review_due_date),
            'date_completed' => $this->shortDate($completed),
            'status'         => self::STATUS_LABELS[$row->status] ?? Str::headline((string) $row->status),
            'recommendation' => $row->recommendation ? Str::headline($row->recommendation) : '—',
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Shared helpers                                                     */
    /* ------------------------------------------------------------------ */

    private function validateFilters(Request $request, array $extra = []): array
    {
        return $request->validate(array_merge([
            'from'          => 'nullable|date',
            'to'            => 'nullable|date|after_or_equal:from',
            'academic_year' => ['nullable', 'regex:/^\d{4}(-\d{4})?$/'],
            'journal_id'    => 'nullable|integer',
            'format'        => 'nullable|in:pdf',
            'columns'       => 'nullable|array',
            'columns.*'     => 'string',
        ], $extra));
    }

    /**
     * Columns the user ticked. Keeps the defined order, ignores unknown keys,
     * and falls back to every column when nothing valid was chosen.
     */
    private function resolveColumns(array $filters, array $available): array
    {
        $requested = array_filter((array) ($filters['columns'] ?? []), 'is_string');
        $selected = array_intersect_key($available, array_flip($requested));

        return $selected ?: $available;
    }

    private function publicationColumns(bool $isAuthorView): array
    {
        $columns = [
            'reference_no' => 'Ref. No.',
            'title'        => 'Title',
            'author'       => 'Author',
            'co_authors'   => 'Co-authors',
            'journal'      => 'Journal',
            'volume_issue' => 'Volume / Issue',
            'doi'          => 'DOI',
            'published_at' => 'Date Published',
        ];

        if ($isAuthorView) {
            $columns['certificate'] = 'Certificate';
        }

        return $columns;
    }

    private function reviewColumns(bool $isStaffView): array
    {
        $columns = [
            'reviewer'       => 'Reviewer',
            'reference_no'   => 'Ref. No.',
            'title'          => 'Title',
            'journal'        => 'Journal',
            'round'          => 'Round',
            'review_type'    => 'Review Type',
            'date_invited'   => 'Date Invited',
            'date_responded' => 'Date Responded',
            'due_date'       => 'Due Date',
            'date_completed' => 'Date Completed',
            'status'         => 'Status',
            'recommendation' => 'Recommendation',
        ];

        // A reviewer's own report doesn't need their name on every row.
        if (! $isStaffView) {
            unset($columns['reviewer']);
        }

        return $columns;
    }

    /** Academic year wins over a custom date range when both are sent. */
    private function resolveRange(array $filters): array
    {
        if (! empty($filters['academic_year'])) {
            return AcademicYear::range($filters['academic_year']);
        }

        return [
            ! empty($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : null,
            ! empty($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : null,
        ];
    }

    /** Human readable "what filters were used" lines for the report header. */
    private function filterSummary(array $filters, ?Carbon $from, ?Carbon $to, array $named): array
    {
        $summary = [];

        if (! empty($filters['academic_year'])) {
            $summary['Academic Year'] = $filters['academic_year'];
        } elseif ($from || $to) {
            $summary['Period'] = ($from?->format('M d, Y') ?? 'Beginning') . ' to ' . ($to?->format('M d, Y') ?? 'Present');
        }

        foreach ($named as $label => $value) {
            if ($value) {
                $summary[$label] = $value;
            }
        }

        return $summary;
    }

    private const ROLE_LABELS = [
        'publication_director' => 'Publication Director',
        'eic'                  => 'Editor-in-Chief',
        'author'               => 'Author',
        'reviewer'             => 'Reviewer',
    ];

    /**
     * Header, date range and signatory data shared by every PDF report.
     * $dataMin / $dataMax are the earliest and latest dates actually found,
     * used to describe the range when no date filter was applied.
     */
    private function reportHeader(User $user, string $prefix, array $filters, ?Carbon $from, ?Carbon $to, $dataMin, $dataMax, string $dateBasis): array
    {
        $fmt = fn ($d) => Carbon::parse($d)->format('M d, Y');

        if (! empty($filters['academic_year'])) {
            $rangeLabel = 'Academic Year ' . $filters['academic_year'];
            $rangeDates = $fmt($from) . ' – ' . $fmt($to);
        } elseif ($from || $to) {
            $rangeLabel = 'Custom Date Range';
            $rangeDates = ($from ? $fmt($from) : ($dataMin ? $fmt($dataMin) : 'Beginning'))
                . ' – ' . ($to ? $fmt($to) : 'Present');
        } else {
            $rangeLabel = 'All Dates';
            $rangeDates = ($dataMin && $dataMax) ? $fmt($dataMin) . ' – ' . $fmt($dataMax) : 'No records';
        }

        $roleName = $user->getRoleNames()->first();

        return [
            'reportNo'      => $prefix . '-' . now()->format('Ymd-His') . '-' . str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
            'rangeLabel'    => $rangeLabel,
            'rangeDates'    => $rangeDates,
            'dateBasis'     => $dateBasis,
            'generatedRole' => self::ROLE_LABELS[$roleName] ?? Str::headline((string) $roleName),
            'generatedEmail' => $user->email,
            'generatedDate' => now()->format('F d, Y'),
            'logoData'      => $this->logoDataUri(),
        ];
    }

    /** Inline the logo so DomPDF never needs remote/file access. */
    private function logoDataUri(): ?string
    {
        $path = public_path('images/logo.png');

        return is_file($path)
            ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($path))
            : null;
    }

    private function fullName(?string $first, ?string $middleInitial, ?string $last): string
    {
        $middle = $middleInitial ? rtrim($middleInitial, '.') . '.' : null;

        return trim(collect([$first, $middle, $last])->filter()->implode(' ')) ?: '—';
    }

    private function shortDate($value): string
    {
        return $value ? Carbon::parse($value)->format('M d, Y') : '—';
    }
}
