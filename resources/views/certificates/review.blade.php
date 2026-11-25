<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate of Research Manuscript Review - {{ $manuscript->reference_no }}</title>
    <style>
        @page {
            size: landscape;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            background-color: #f3f4f6;
        }
        .certificate-container {
            position: relative;
            width: 1122px;
            height: 794px;
            background-color: #ffffff;
            background-image: url("{{ asset('images/certificate-review-bg.png') }}"), url("{{ asset('images/certificate-bg.png') }}");
            background-size: 100% 100%;
            background-repeat: no-repeat;
            margin: 20px auto;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            box-sizing: border-box;
            padding: 110px 85px 46px 85px;
        }

        /* CENTER TITLE & AUTHORS */
        .center-block {
            text-align: center;
            padding: 0 30px;
        }
        .cert-title-1 {
            font-size: 56px;
            font-weight: 900;
            color: #1d4ed8;
            letter-spacing: 3px;
            margin: 0;
            line-height: 1.05;
            text-transform: uppercase;
        }
        .cert-title-2 {
            font-size: 34px;
            font-weight: 900;
            color: #15803d;
            -webkit-text-stroke: 1px #052e16;
            margin: 4px 0 14px 0;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .presented-to {
            font-size: 19px;
            color: #9a3412;
            font-style: italic;
            margin-bottom: 10px;
        }
        .authors {
            font-size: 30px;
            font-weight: bold;
            font-style: italic;
            color: #0f172a;
            margin-bottom: 14px;
            line-height: 1.2;
        }
        .review-statement {
            font-size: 18px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0 auto 18px auto;
            max-width: 780px;
        }

        /* METADATA & JOURNAL COVER */
        .metadata-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 0 45px;
        }
        .metadata-block {
            text-align: left;
            font-size: 15.5px;
            color: #0f172a;
            line-height: 1.5;
            flex: 1;
        }
        .meta-row {
            margin-bottom: 5px;
        }
        .meta-label {
            color: #9a3412;
            font-weight: bold;
            display: inline-block;
            width: 215px;
        }
        .meta-value {
            font-weight: bold;
            color: #0f172a;
        }
        .research-title-text {
            font-weight: bold;
            font-style: italic;
            color: #0f172a;
        }

        .journal-cover-wrapper {
            margin-left: 32px;
        }
        .journal-cover-img {
            max-width: 125px;
            max-height: 165px;
            width: auto;
            height: auto;
            border: 2px solid #cbd5e1;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.14);
        }

        /* CONGRATULATORY & DATE GIVEN */
        .congrats-line {
            text-align: center;
            margin-top: 30px;
            font-size: 20px;
            font-style: italic;
            color: #1e293b;
        }
        .given-this {
            text-align: center;
            margin-top: 30px;
            font-size: 18px;
            font-style: italic;
            font-weight: bold;
            color: #1e293b;
        }

        /* PRINT BUTTON */
        .print-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background-color: #15803d;
            color: #ffffff;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15);
        }
        @media print {
            body {
                background: none;
            }
            .certificate-container {
                margin: 0;
                box-shadow: none;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="certificate-container">

        <!-- MAIN TITLE & AUTHORS -->
        <div class="center-block">
            <h1 class="cert-title-1">CERTIFICATE</h1>
            <h2 class="cert-title-2">OF RESEARCH MANUSCRIPT REVIEW</h2>

            <div class="presented-to">is proudly presented to</div>

            <div class="authors">
                {{ $primaryAuthor->name ?? trim(($primaryAuthor->first_name ?? '') . ' ' . ($primaryAuthor->last_name ?? '')) }}
                @if($coAuthors && $coAuthors->count())
                    @foreach($coAuthors as $author)
                        <br>{{ $author->name ?? trim(($author->first_name ?? '') . ' ' . ($author->last_name ?? '')) }}
                    @endforeach
                @endif
            </div>

            <p class="review-statement">
                for passing a thorough peer review of a research article.
            </p>
        </div>

        <!-- PUBLICATION METADATA & COVER -->
        <div class="metadata-wrapper">
            <div class="metadata-block">
                <div class="meta-row">
                    <span class="meta-label">Publication Title:</span>
                    <span class="meta-value">
                        {{ $manuscript->journal->title ?? 'Academic Research Journal' }}
                        Vol. {{ $manuscript->volume ?? '1' }}
                        Issue No. {{ $manuscript->issue_number ?? '1' }}
                    </span>
                </div>

                <div class="meta-row">
                    <span class="meta-label">ISSN:</span>
                    <span class="meta-value">
                        {{ $manuscript->journal->online_issn ?? 'XXXX-XXXX' }} (Online) &amp;
                        {{ $manuscript->journal->print_issn ?? 'XXXX-XXXX' }} (Print)
                    </span>
                </div>

                <div class="meta-row">
                    <span class="meta-label">Title of Research:</span>
                    <span class="research-title-text">"{{ $manuscript->title }}"</span>
                </div>

                <div class="meta-row">
                    <span class="meta-label">Date of Publication/Coverage:</span>
                    <span class="meta-value">
                        {{ $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at)->format('F Y') : now()->format('F Y') }}
                    </span>
                </div>
            </div>

            @if($manuscript->journal && $manuscript->journal->cover_image_path)
                <div class="journal-cover-wrapper">
                    <img src="{{ Storage::url($manuscript->journal->cover_image_path) }}" alt="Journal Cover" class="journal-cover-img">
                </div>
            @endif
        </div>

        <!-- CONGRATULATIONS & DATE GIVEN -->
        @php
            $publishDate = $manuscript->published_at ? \Carbon\Carbon::parse($manuscript->published_at) : now();
        @endphp
        <div class="congrats-line">
            We heartily congratulate you on your new achievement of publishing a research article!
        </div>
        <div class="given-this">
            Given this {{ $publishDate->format('jS') }} day of {{ $publishDate->format('F Y') }}.
        </div>

    </div>

    <button class="print-btn" onclick="window.print()">Print / Download PDF</button>
</body>
</html>
