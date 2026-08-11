<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('TWG Endorsement') }} - {{ $manuscript->reference_no }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 max-w-7xl mx-auto w-full">

        <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs font-medium text-gray-500 hover:text-[#11244E] transition-colors mb-4">
            ← Back to Dashboard
        </a>

        <div class="space-y-6">

            <x-eic-tracker :manuscript="$manuscript" :viewingStage="$stage ?? null" />

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Revision Compliance (read-only summary) -->
            <div class="bg-white p-6 shadow sm:rounded-lg space-y-3">
                <div class="border-b pb-3">
                    <h3 class="text-lg font-bold text-gray-900">Revision Compliance</h3>
                </div>

                @php
                    $complianceItems = [
                        'Reviewer concerns addressed' => 'Verified',
                        'Revision completeness'       => 'Complete',
                        'Formatting compliance'       => 'Compliant',
                        'Ethical compliance'          => 'Approved',
                        'Citation validation'         => 'Validated',
                        'Plagiarism verification'     => 'Passed',
                    ];
                @endphp

                @foreach($complianceItems as $label => $status)
                    <div class="flex items-center justify-between bg-emerald-50 px-4 py-3 rounded-xl">
                        <span class="text-sm text-gray-800">✓ {{ $label }}</span>
                        <span class="text-xs font-semibold bg-emerald-100 text-emerald-800 px-2 py-1 rounded-full">{{ $status }}</span>
                    </div>
                @endforeach
            </div>

            <!-- Endorsement Decision -->
            <div class="bg-blue-50 border border-blue-100 p-6 rounded-xl space-y-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Endorsement Decision</h3>
                    <p class="text-xs text-gray-500">Select decision and provide justification</p>
                </div>

                <form action="{{ route('eic.manuscripts.endorse', $manuscript) }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="decision" class="block text-sm font-medium text-gray-700 mb-1">
                            Endorsement Decision <span class="text-red-500">*</span>
                        </label>
                        <select name="decision" id="decision" required class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select endorsement decision...</option>
                            <option value="endorse">Endorse for Production</option>
                            <option value="endorse_with_comments">Endorse with Comments</option>
                            <option value="not_endorse">Do Not Endorse</option>
                        </select>
                    </div>

                    <div>
                        <label for="justification" class="block text-sm font-medium text-gray-700 mb-1">
                            Editorial Justification
                        </label>
                        <textarea name="justification" id="justification" rows="3"
                            placeholder="Provide detailed justification for your endorsement decision..."
                            class="w-full border-gray-300 rounded-xl shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-bold shadow-md transition">
                            Submit Endorsement Decision
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>