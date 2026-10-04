<x-app-layout>

@php
    $user = auth()->user();
@endphp

<!-- Inline Style for the Darker Right-to-Center Moving Soft Gradient Animation -->
<style>
    @keyframes slideDarkGradientRightToMiddle {
        0% {
            background-position: 100% 50%;
        }
        50% {
            background-position: 50% 50%;
        }
        100% {
            background-position: 100% 50%;
        }
    }

    .animated-darker-right-gradient {
        background: linear-gradient(135deg, #071026 40%, #0d1b3e 70%, #152c5c 100%);
        background-size: 250% 250%;
        animation: slideDarkGradientRightToMiddle 8s ease infinite;
    }
</style>

<!-- Main Container -->
<div class="py-6 px-4 sm:px-6 max-w-[1200px] mx-auto w-full font-sans text-xs space-y-5">
    
    <!-- Welcome Banner Section with Animated Gradient -->
    <div class="relative animated-darker-right-gradient rounded-xl py-4 px-6 text-white shadow-sm overflow-hidden flex items-center justify-between border-b-2 border-blue-900/40">
        
        <!-- Left Content: Welcome Text and Portal Info -->
        <div class="relative z-10">
            <p class="text-blue-200 text-[10px] font-semibold uppercase tracking-wider mb-0.5">Reviewer Portal</p>
            <h1 class="text-xl font-bold">Welcome back, {{ Auth::user()->first_name ?? 'Reviewer' }} {{ Auth::user()->last_name ?? '' }} 👋</h1>
            <p class="mt-0.5 text-blue-100 text-xs max-w-xl font-light">
                Evaluate assigned manuscripts, track review timelines, and submit professional reviewer assessments.
            </p>
        </div>

        <!-- Books Graphic Illustration -->
        <div class="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none z-10">
            <svg class="w-72 h-24 opacity-95" viewBox="-75 -8 260 115" xmlns="http://www.w3.org/2000/svg">
                
                <!-- Book 1 -->
                <g transform="translate(-17, 78)">
                    <rect x="0" y="0" width="72" height="22" rx="3" fill="#e2e8f0" />
                    <line x1="16" y1="3" x2="16" y2="19" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="52" y1="3" x2="52" y2="19" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>

                <!-- Book 2 -->
                <g transform="translate(67, 100) rotate(-18)">
                    <rect x="0" y="-85" width="22" height="85" rx="3" fill="#f8fafc" />
                    <line x1="4" y1="-65" x2="18" y2="-65" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="4" y1="-20" x2="18" y2="-20" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>

                <!-- Book 3 -->
                <g transform="translate(90, 2)">
                    <rect x="0" y="0" width="26" height="98" rx="3" fill="#e2e8f0" />
                    <line x1="4" y1="18" x2="22" y2="18" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="4" y1="82" x2="22" y2="82" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>

                <!-- Book 4 -->
                <g transform="translate(119, 14)">
                    <rect x="0" y="0" width="14" height="86" rx="3" fill="#cbd5e1" />
                    <line x1="2" y1="16" x2="12" y2="16" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                    <line x1="2" y1="72" x2="12" y2="72" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                </g>

                <!-- Book 5 -->
                <g transform="translate(136, 6)">
                    <rect x="0" y="0" width="20" height="94" rx="3" fill="#f8fafc" />
                    <line x1="3" y1="18" x2="17" y2="18" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="3" y1="78" x2="17" y2="78" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>

                <!-- Book 6 -->
                <g transform="translate(159, 18)">
                    <rect x="0" y="0" width="16" height="82" rx="3" fill="#e2e8f0" />
                    <line x1="3" y1="15" x2="13" y2="15" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                    <line x1="3" y1="68" x2="13" y2="68" stroke="#071026" stroke-width="2" stroke-linecap="round" />
                </g>

                <!-- Book 7 -->
                <g transform="translate(178, 4)">
                    <rect x="0" y="0" width="25" height="96" rx="3" fill="#cbd5e1" />
                    <line x1="4" y1="18" x2="21" y2="18" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                    <line x1="4" y1="80" x2="21" y2="80" stroke="#071026" stroke-width="2.5" stroke-linecap="round" />
                </g>

            </svg>
        </div>
    </div>

    <!-- Needs Attention (role-scoped) -->
    <x-needs-attention />

    <!-- Statistics Cards Section (5 Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mt-5">
        
        <!-- Statistic Card 1: Invited -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-yellow-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $pendingInvitationsCount ?? 0 }}</h2>
                <p class="text-gray-500 text-xs font-medium">Invited</p>
            </div>
        </div>

        <!-- Statistic Card 2: In Progress -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-purple-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $inProgressCount ?? 0 }}</h2>
                <p class="text-gray-500 text-xs font-medium">In Progress</p>
            </div>
        </div>

        <!-- Statistic Card 3: Completed -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-green-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $completedReviewsCount ?? 0 }}</h2>
                <p class="text-gray-500 text-xs font-medium">Completed</p>
            </div>
        </div>

        <!-- Statistic Card 4: Declined -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-red-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $declinedReviewsCount ?? 0 }}</h2>
                <p class="text-gray-500 text-xs font-medium">Declined</p>
            </div>
        </div>

        <!-- Statistic Card 5: Cancelled -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-3 px-4 flex items-center gap-4">
            <div class="text-gray-600 flex items-center justify-center flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900 leading-none mb-1">{{ $cancelledReviewsCount ?? 0 }}</h2>
                <p class="text-gray-500 text-xs font-medium">Cancelled</p>
            </div>
        </div>
    </div>

    <!-- Manuscripts Table Section -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-6 mt-5">
        <div class="mb-4">
            <h2 class="text-lg font-bold text-[#1F2B4D]">Assigned Manuscripts</h2>
            <p class="text-xs text-gray-600">Manage peer review requests and evaluate assigned manuscripts.</p>
        </div>

        <!-- Search & Filter Controls -->
        <form method="GET" action="{{ route('reviewer.dashboard') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 mb-4">
            
            <!-- Search Input Field -->
            <div class="relative w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title or ID..." class="w-full bg-white border border-gray-200 text-gray-900 text-xs rounded-xl pl-9 pr-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm outline-none transition">
            </div>

            <!-- Status Filter Dropdown -->
            <div class="relative w-full sm:w-48">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                </div>
                <select name="status" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 text-gray-700 text-xs rounded-xl pl-9 pr-8 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none shadow-sm appearance-none cursor-pointer">
                    <option value="">All Status</option>
                    <option value="invited" @selected(request('status') == 'invited')>Invited</option>
                    <option value="in_progress" @selected(request('status') == 'in_progress')>In Progress</option>
                    <option value="completed" @selected(request('status') == 'completed')>Completed</option>
                    <option value="declined" @selected(request('status') == 'declined')>Declined</option>
                    <option value="cancelled" @selected(request('status') == 'cancelled')>Cancelled</option>
                </select>
                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </div>
            </div>
        </form>

        <!-- Manuscripts Data Table -->
        <div class="overflow-x-auto relative border border-gray-100 rounded-xl">
            <table class="w-full border-collapse min-w-[900px]">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white sticky top-0 z-10 shadow-sm">
                        <th class="pb-3 pt-3 px-3 w-[15%] text-center whitespace-nowrap border-r border-gray-100">Reference No.</th>
                        <th class="pb-3 pt-3 px-3 w-[35%] text-center border-r border-gray-100">Title</th>
                        <th class="pb-3 pt-3 px-3 w-[25%] text-center border-r border-gray-100">Journal</th>
                        <th class="pb-3 pt-3 px-3 w-[15%] text-center whitespace-nowrap border-r border-gray-100">Status</th>
                        <th class="pb-3 pt-3 px-3 w-[10%] text-center whitespace-nowrap">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 text-xs">
                    
                    @forelse($list ?? [] as $item)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-4 px-3 font-mono text-gray-500 font-medium text-center whitespace-nowrap border-r border-gray-100">
                                {{ $item->manuscript->reference_no ?? $item->reference_no }}
                            </td>
                            <td class="py-4 px-3 text-left border-r border-gray-100">
                                <div class="font-semibold text-gray-900 text-justify text-xs line-clamp-1">{{ $item->manuscript->title ?? $item->title }}</div>
                            </td>
                            <td class="py-4 px-3 text-gray-600 text-center border-r border-gray-100">
                                {{ $item->manuscript->journal->title ?? ($item->journal_title ?? 'N/A') }}
                            </td>
                            <td class="py-4 px-3 text-center whitespace-nowrap border-r border-gray-100">
                                @php
                                    $reviewStatus = $item->status ?? 'invited';
                                    $statusBadgeColors = match($reviewStatus) {
                                        'completed', 'review_submitted' => 'bg-emerald-100 text-emerald-800',
                                        'in_progress' => 'bg-purple-100 text-purple-800',
                                        'declined' => 'bg-red-100 text-red-800',
                                        'cancelled' => 'bg-gray-100 text-gray-800',
                                        default => 'bg-blue-100 text-blue-800'
                                    };
                                    $statusLabel = match($reviewStatus) {
                                        'completed', 'review_submitted' => 'Review Submitted',
                                        'in_progress' => 'In Progress',
                                        'declined' => 'Declined',
                                        'cancelled' => 'Cancelled',
                                        default => 'Invited'
                                    };
                                @endphp
                                <span class="inline-block px-2.5 py-1 rounded-full font-semibold {{ $statusBadgeColors }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center">
                                    <a href="{{ route('reviewer.manuscripts.show', $item->manuscript_id ?? $item->id) }}" class="border border-blue-200 text-blue-600 hover:bg-blue-50 px-2.5 py-1 rounded-lg font-semibold inline-flex items-center gap-1 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        View
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500 italic">
                                No reviewer invitations or assigned manuscripts found.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>
</div>

</x-app-layout>