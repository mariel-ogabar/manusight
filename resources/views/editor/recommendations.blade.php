<x-app-layout>
    <div class="py-6 px-4 sm:px-6 max-w-4xl mx-auto w-full font-sans text-xs flex flex-col items-center">
        
        <!-- Main Wrapper Centered -->
        <div class="w-full max-w-4xl">
            
            <!-- Back Link -->
            <a href="{{ route('editor.dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
                ← Back to Dashboard
            </a>
            
            <!-- Header Section (Matching Notification Layout) -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-[#11244E]">Recommendations</h1>
                    <p class="text-gray-500 text-sm mt-1">Track your submitted editorial recommendations and their current EIC status.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs mb-4">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Recommendations List Container -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-2xs divide-y divide-gray-100 overflow-hidden text-left">
                @forelse($recommendations as $rec)
                    <div class="p-6 flex items-start gap-4 hover:bg-gray-50/50 transition">
                        
                        <!-- Content Area -->
                        <div class="flex-1 space-y-2">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-bold text-gray-900">{{ $rec->manuscript_title }}</h3>
                                
                                <!-- Badges -->
                                <div class="flex gap-2">
                                    @php
                                        $recType = strtolower($rec->recommendation ?? 'accept');
                                        $status = $rec->status ?? 'pending_eic';
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide 
                                        {{ in_array($recType, ['accept', 'positive']) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $recType == 'accept' ? '✓ Accept' : '↻ Revise' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-gray-100 text-gray-700">
                                        {{ $status == 'eic_approved' ? 'EIC Approved' : 'Pending EIC' }}
                                    </span>
                                </div>
                            </div>
                            
                            <p class="text-xs text-gray-600 leading-relaxed font-medium italic">
                                "{{ $rec->remarks ?? 'No remarks provided.' }}"
                            </p>
                            
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-[10px] text-gray-400 font-medium">📅 Submitted {{ \Carbon\Carbon::parse($rec->created_at)->format('M d, Y') }}</span>
                                <a href="{{ route('editor.manuscripts.stage', [$rec->manuscript_id, 'editor_recommendation']) }}" class="text-blue-600 hover:text-blue-800 font-bold text-[10px] uppercase tracking-wide">
                                    View Manuscript →
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center text-gray-500 text-sm">
                        No editorial recommendations submitted yet.
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if(isset($recommendations) && method_exists($recommendations, 'links'))
                <div class="mt-6">
                    {{ $recommendations->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>