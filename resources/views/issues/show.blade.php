@php
    $stages = [
        'draft_preparation' => 'Draft Preparation',
        'layout_compilation' => 'Layout Compilation',
        'issue_proofreading' => 'Issue Proofreading',
        'publication' => 'Publication',
    ];
    $stageKeys = array_keys($stages);
    $currentIndex = array_search($issue->stage, $stageKeys);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $issue->journal->title }} — Vol. {{ $issue->volume }}, No. {{ $issue->issue_number }}
            @if($issue->title) &mdash; {{ $issue->title }} @endif
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-green-100 text-green-700 rounded">{{ session('success') }}</div>
            @endif

            {{-- Stage tracker --}}
            <div class="bg-white p-6 shadow sm:rounded-lg overflow-x-auto">
                <div class="flex items-center justify-between min-w-[700px]">
                    @foreach($stages as $key => $label)
                        @php $index = array_search($key, $stageKeys); @endphp
                        <div class="flex items-center space-x-2 flex-1">
                            <div class="flex flex-col items-center">
                                <div @class([
                                    'w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm',
                                    'bg-indigo-900 text-white ring-4 ring-indigo-100' => $index === $currentIndex,
                                    'bg-emerald-600 text-white' => $index < $currentIndex,
                                    'bg-gray-200 text-gray-500' => $index > $currentIndex,
                                ])>
                                    {{ $index + 1 }}
                                </div>
                                <span @class([
                                    'text-xs mt-1 text-center font-semibold',
                                    'text-indigo-900' => $index === $currentIndex,
                                    'text-gray-700' => $index < $currentIndex,
                                    'text-gray-400' => $index > $currentIndex,
                                ])>{{ $label }}</span>
                            </div>
                            @if(!$loop->last)
                                <div class="flex-1 h-0.5 {{ $index < $currentIndex ? 'bg-emerald-600' : 'bg-gray-200' }}"></div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Table of contents --}}
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Table of Contents</h3>
                @if($issue->manuscripts->isEmpty())
                    <p class="text-sm text-gray-400 italic">No manuscripts curated into this issue yet.</p>
                @else
                    <ol class="divide-y divide-gray-100">
                        @foreach($issue->manuscripts as $manuscript)
                            <li class="py-2 flex items-center gap-3 text-sm">
                                <span class="text-gray-400 w-6">{{ $loop->iteration }}.</span>
                                <span class="font-medium text-gray-900">{{ $manuscript->title }}</span>
                                <span class="text-gray-400">({{ $manuscript->reference_no }})</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            {{-- Draft Preparation panel --}}
            @if($issue->stage === 'draft_preparation')
                <div class="bg-white p-6 shadow sm:rounded-lg">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Draft Preparation</h3>

                    @can('manageDraft', $issue)
                        @php
                            $selectable = $issue->manuscripts->concat($eligibleManuscripts)->unique('id');
                            $attachedIds = $issue->manuscripts->pluck('id')->all();
                        @endphp

                        <form method="POST" action="{{ route('issues.manuscripts.sync', $issue) }}" class="space-y-3">
                            @csrf
                            @if($selectable->isEmpty())
                                <p class="text-sm text-gray-400 italic">
                                    No manuscripts are currently marked "ready for publication" for this journal.
                                </p>
                            @else
                                <ul class="divide-y divide-gray-100 border rounded-md">
                                    @foreach($selectable as $manuscript)
                                        <li class="flex items-center gap-3 px-3 py-2 text-sm">
                                            <input type="checkbox" name="manuscript_ids[]" value="{{ $manuscript->id }}"
                                                   id="ms-{{ $manuscript->id }}"
                                                   @checked(in_array($manuscript->id, $attachedIds))
                                                   class="rounded border-gray-300">
                                            <label for="ms-{{ $manuscript->id }}" class="flex-1">
                                                <span class="font-medium text-gray-900">{{ $manuscript->title }}</span>
                                                <span class="text-gray-400">({{ $manuscript->reference_no }})</span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="text-xs text-gray-500">
                                    Checked items are included, in the order they appear above. Uncheck and re-check
                                    an item to move it to the end of that order.
                                </p>
                            @endif
                            <x-primary-button>Save Contents</x-primary-button>
                        </form>

                        <div class="flex items-center gap-3 mt-6 pt-6 border-t">
                            <a href="{{ route('issues.download-all', $issue) }}"
                               class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                Download All (ZIP)
                            </a>

                            <form method="POST" action="{{ route('issues.advance', $issue) }}">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                                    Advance to Layout Compilation
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 italic">Waiting on the Editor-in-Chief to curate this issue.</p>
                    @endcan
                </div>
            @endif

            {{-- Layout Compilation panel --}}
            @if($issue->stage === 'layout_compilation')
                <div class="bg-white p-6 shadow sm:rounded-lg">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Layout Compilation</h3>

                    @if($issue->compiled_file_path)
                        <p class="text-sm text-gray-700 mb-4">
                            Compiled file uploaded:
                            <a href="{{ asset('storage/' . $issue->compiled_file_path) }}" target="_blank"
                               class="text-blue-600 hover:underline">view file</a>
                        </p>
                    @else
                        <p class="text-sm text-gray-400 italic mb-4">No compiled file uploaded yet.</p>
                    @endif

                    @can('manageLayout', $issue)
                        <form method="POST" action="{{ route('issues.layout.upload', $issue) }}"
                              enctype="multipart/form-data" class="flex items-center gap-3 mb-6">
                            @csrf
                            <input type="file" name="compiled_file" required class="text-sm">
                            <x-secondary-button type="submit">Upload</x-secondary-button>
                        </form>

                        <form method="POST" action="{{ route('issues.advance', $issue) }}">
                            @csrf
                            <button type="submit" @disabled(!$issue->compiled_file_path)
                                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed">
                                Advance to Issue Proofreading
                            </button>
                        </form>
                    @else
                        <p class="text-sm text-gray-500 italic">
                            {{ $issue->journal->twgCoordinator ? 'Waiting on the TWG Coordinator to upload the compiled file.' : 'Waiting on the TWG Coordinator.' }}
                        </p>
                    @endcan
                </div>
            @endif

            {{-- Issue Proofreading panel --}}
            @if($issue->stage === 'issue_proofreading')
                <div class="bg-white p-6 shadow sm:rounded-lg">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Issue Proofreading</h3>

                    @if($issue->final_proof_path)
                        <p class="text-sm text-gray-700 mb-4">
                            Final proof uploaded:
                            <a href="{{ asset('storage/' . $issue->final_proof_path) }}" target="_blank"
                               class="text-blue-600 hover:underline">view file</a>
                        </p>
                    @else
                        <p class="text-sm text-gray-400 italic mb-4">No final proof uploaded yet.</p>
                    @endif

                    @can('manageProofing', $issue)
                        <form method="POST" action="{{ route('issues.proof.upload', $issue) }}"
                              enctype="multipart/form-data" class="flex items-center gap-3 mb-6">
                            @csrf
                            <input type="file" name="final_proof" required class="text-sm">
                            <x-secondary-button type="submit">Upload</x-secondary-button>
                        </form>

                        <form method="POST" action="{{ route('issues.advance', $issue) }}">
                            @csrf
                            <button type="submit" @disabled(!$issue->final_proof_path)
                                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed">
                                Advance to Publication
                            </button>
                        </form>
                    @else
                        <p class="text-sm text-gray-500 italic">Waiting on the Editor-in-Chief to upload and approve the final proof.</p>
                    @endcan
                </div>
            @endif

            {{-- Publication panel --}}
            @if($issue->stage === 'publication')
                <div class="bg-white p-6 shadow sm:rounded-lg">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Publication</h3>

                    @can('managePublication', $issue)
                        @if($issue->isLive())
                            <p class="text-sm text-emerald-700 font-semibold">
                                Live since {{ $issue->publish_date?->format('M j, Y') ?? '—' }}.
                            </p>
                        @else
                            <div class="mb-6">
                                <form method="POST" action="{{ route('issues.publish-date.set', $issue) }}" class="flex items-end gap-3">
                                    @csrf
                                    <div>
                                        <x-input-label for="publish_date" value="Publish Date" />
                                        <input type="date" id="publish_date" name="publish_date"
                                               value="{{ $issue->publish_date?->format('Y-m-d') }}"
                                               class="mt-1 block rounded-md border-gray-300 text-sm" required>
                                    </div>
                                    <x-secondary-button type="submit">
                                        {{ $issue->publish_date ? 'Update Date' : 'Set Date' }}
                                    </x-secondary-button>
                                </form>
                                @unless($issue->publish_date)
                                    <p class="text-xs text-gray-500 mt-1">No date set yet.</p>
                                @endunless
                            </div>

                            <div class="flex items-center gap-3">
                                <form method="POST" action="{{ route('issues.lock.toggle', $issue) }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700">
                                        {{ $issue->is_locked ? 'Unlock' : 'Lock' }}
                                    </button>
                                </form>

                                @if($issue->isLocked())
                                    <form method="POST" action="{{ route('issues.go-live', $issue) }}">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">
                                            Go Live
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400 italic">Lock the issue before it can go live.</span>
                                @endif
                            </div>
                        @endif
                    @else
                        <p class="text-sm text-gray-500 italic mb-2">Awaiting the Publication Director.</p>
                        @if($issue->isLive())
                            <p class="text-sm text-emerald-700 font-semibold">
                                Live since {{ $issue->publish_date?->format('M j, Y') ?? '—' }}.
                            </p>
                        @elseif($issue->isLocked())
                            <p class="text-sm text-amber-700">
                                Locked{{ $issue->publish_date ? ', publish date set for ' . $issue->publish_date->format('M j, Y') : ', no publish date set yet' }}.
                            </p>
                        @else
                            <p class="text-sm text-gray-500">
                                Pending{{ $issue->publish_date ? ', publish date set for ' . $issue->publish_date->format('M j, Y') : ', no publish date set yet' }}.
                            </p>
                        @endif
                    @endcan
                </div>
            @endif

        </div>
    </div>
</x-app-layout>