<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-5xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-5xl">
            
            <!-- Back Link -->
            <a href="{{ route('twg.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-[#11244E]">Issue Management</h1>
                    <p class="text-gray-500 text-sm mt-1">Manage journal volumes and production workflow for each issue.</p>
                </div>
                <div>
                    <a href="{{ route('twg.issues.create') }}" class="inline-flex items-center gap-1 bg-[#11244E] hover:bg-[#1E386B] text-white font-semibold py-2 px-4 rounded-xl transition duration-150 ease-in-out text-xs shadow-sm">
                        + New Issue
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs mb-4">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Issues List Container -->
            <div class="space-y-4">
                @forelse($issues ?? [] as $issue)
                    @php
                        $status = strtolower($issue->status ?? 'open');
                        
                        // Badge styling based on status
                        $statusBadgeColor = match($status) {
                            'resolved'    => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                            'in_progress' => 'bg-blue-50 text-blue-700 border border-blue-200',
                            'open'        => 'bg-amber-50 text-amber-700 border border-amber-200',
                            default       => 'bg-gray-100 text-gray-700 border border-gray-200',
                        };
                        
                        $statusLabel = match($status) {
                            'resolved'    => 'Resolved',
                            'in_progress' => 'In Progress',
                            'open'        => 'Open',
                            default       => ucfirst($status),
                        };

                        $isResolved = $status === 'resolved';
                    @endphp

                    <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-gray-300 transition">
                        
                        <!-- Left Details Area -->
                        <div class="space-y-2 flex-1">
                            <div class="flex items-center gap-3">
                                <h3 class="text-sm font-bold text-gray-900">
                                    {{ $issue->title }}
                                </h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $statusBadgeColor }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            
                            <!-- Metadata -->
                            <div class="flex flex-wrap items-center gap-4 text-gray-500 text-[11px] font-medium">
                                <div class="flex items-center gap-1.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Manuscript ID: {{ optional($issue->manuscript)->reference_no ?? 'N/A' }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>Stage: {{ ucwords(str_replace('_', ' ', $issue->stage)) }}</span>
                                </div>
                                <div class="text-gray-400 text-[10px]">
                                    Priority: <span class="font-bold uppercase {{ $issue->priority == 'high' ? 'text-red-500' : 'text-gray-600' }}">{{ $issue->priority }}</span>
                                </div>
                            </div>

                            @if($issue->description)
                                <p class="text-gray-600 text-xs italic mt-1">
                                    "{{ $issue->description }}"
                                </p>
                            @endif
                        </div>

                        <!-- Right Action Status Update Form -->
                        <div>
                            <form action="{{ route('twg.issues.update-status', $issue->id) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="bg-white border border-gray-200 text-gray-700 text-xs rounded-xl px-3 py-1.5 focus:ring-1 focus:ring-[#11244E] outline-none shadow-sm cursor-pointer">
                                    <option value="open" @selected($issue->status === 'open')>Open</option>
                                    <option value="in_progress" @selected($issue->status === 'in_progress')>In Progress</option>
                                    <option value="resolved" @selected($issue->status === 'resolved')>Resolved</option>
                                </select>
                            </form>
                        </div>
                    </div>
                @empty
                    <!-- Pure dynamic empty state without hardcoded dummy items -->
                    <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center text-gray-400 text-xs italic">
                        No issues found in the database. Click "+ New Issue" to log an issue.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>