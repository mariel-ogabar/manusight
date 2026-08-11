<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Final Editorial Decision') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">
        
        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="space-y-6">

            <!-- ================= EIC TRACKER COMPONENT ================= -->
            <x-eic-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />
            <!-- ================= END TRACKER ================= -->

            <!-- Success Message Alert -->
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif
         
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-6">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Make Final Editorial Decision</h3>
                    <p class="text-xs text-gray-500">Review the peer review reports and make a final decision for this manuscript</p>
                </div>

                <!-- Assigned Editor Info Box -->
                <div class="bg-gray-50 border border-gray-200 p-4 rounded-xl flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Assigned Section Editor</span>
                        <p class="text-sm font-bold text-gray-800 mt-0.5">
                        {{ $manuscript->assignedEditor->name ?? (($manuscript->assignedEditor->first_name ?? '') . ' ' . ($manuscript->assignedEditor->last_name ?? '')) ?: 'None Assigned' }}
                    </p>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Manuscript Status</span>
                        <p class="text-sm font-bold text-indigo-700 mt-0.5 uppercase">
                            {{ str_replace('_', ' ', $manuscript->stage) }}
                        </p>
                    </div>
                </div>

                <!-- Final Decision Form -->
                <form action="{{ route('eic.manuscripts.final-decision', $manuscript) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="decision" class="block text-sm font-medium text-gray-700 mb-1">Final Decision *</label>
                        <select name="decision" id="decision" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">-- Select Final Decision --</option>
                            <option value="approve">Accept for Publication / Production</option>
                            <option value="revision">Request Revisions</option>
                            <option value="reject">Reject Manuscript</option>
                        </select>
                    </div>

                    <div>
                        <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">Editorial Remarks / Feedback *</label>
                        <textarea name="remarks" id="remarks" rows="4" required placeholder="Provide detailed feedback or reasons for the final decision..." class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="deadline" class="block text-sm font-medium text-gray-700 mb-1">Deadline (If Revision)</label>
                            <input type="date" name="deadline" id="deadline" class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label for="eic_feedback_file" class="block text-sm font-medium text-gray-700 mb-1">Attachment File (PDF/DOCX, Optional)</label>
                            <input type="file" name="eic_feedback_file" id="eic_feedback_file" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-4 border-t">
                        <a href="{{ route('eic.dashboard') }}" class="px-5 py-2.5 bg-gray-200 text-gray-700 rounded-xl text-sm font-bold hover:bg-gray-300 transition">
                            ← Back to Dashboard
                        </a>
                        
                        <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                            Submit Final Decision
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>