<x-app-layout>
    <!-- Main Container Wrapper -->
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">
        
        <!-- Success Flash Message Banner -->
        @if(session('success'))
            <div id="successNotification" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl relative shadow-sm mb-6 transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif

        <!-- Validation Errors Banner -->
        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-5 py-4 shadow-xs mb-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header & Navigation Section with Right-Aligned Add Button Aligned to Subtitle -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                    ← Back to Dashboard
                </a>
                <h1 class="text-xl font-bold text-[#11244E]">Subject Areas Management</h1>
                <p class="text-xs text-gray-600 mt-0.5">Define master subject areas used across journal settings and manuscript submissions.</p>
            </div>

            <div class="flex items-center">
                <button type="button" onclick="openAddModal()" class="inline-flex items-center justify-center gap-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Subject Area
                </button>
            </div>
        </div>

        <!-- Table Container Card -->
        <div class="bg-white rounded-2xl shadow-xs border border-gray-200 overflow-hidden">
            <table class="w-full divide-y divide-gray-100 text-xs" id="subjectTable">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                        <th class="px-6 py-3 text-center border-r border-gray-100">Subject Area Name</th>
                        <th class="px-6 py-3 text-center border-r border-gray-100">Associated Journals</th>
                        <th class="px-6 py-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100 text-xs">
                    @forelse($subjectAreas as $area)
                        <tr class="hover:bg-gray-50/50 transition-colors subject-row" 
                            data-search="{{ strtolower($area->name) }}">
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-100 text-left">
                                <div class="font-bold text-gray-900 text-xs">{{ $area->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap border-r border-gray-100 text-center">
                                <span class="px-2.5 py-0.5 inline-flex text-[11px] font-medium rounded-full bg-blue-50 text-blue-600 border border-blue-200">
                                    {{ $area->journals_count ?? 0 }} {{ (isset($area->journals_count) && $area->journals_count == 1) ? 'Journal' : 'Journals' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center font-medium">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <!-- Delete Button -->
                                    <button type="button"
                                        onclick="openDeleteModal('{{ $area->id }}', '{{ addslashes($area->name) }}')"
                                        class="px-2.5 py-1 text-[11px] font-semibold text-red-500 bg-white border border-red-200 rounded-lg hover:bg-red-50 transition-colors cursor-pointer">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-10 text-center text-gray-500">No subject areas found. Click "+ Add Subject Area" to begin.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

    <!-- Add Subject Area Modal -->
    <div id="addModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden transform transition-all">
            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-900">Add Subject Area</h3>
                <p class="text-xs text-gray-500 mt-0.5">Create a new classification category.</p>
            </div>
            <form action="{{ route('publication-director.subject-areas.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Subject Area Name</label>
                    <input type="text" name="name" required placeholder="e.g., Artificial Intelligence" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-1 focus:ring-[#11244E]">
                </div>
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 mt-6">
                    <button type="button" onclick="closeAddModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-xl text-xs font-medium hover:bg-gray-50 cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 bg-[#11244E] text-white rounded-xl text-xs font-medium hover:bg-opacity-90 shadow-sm cursor-pointer">Save Subject Area</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Subject Area Modal -->
    <div id="editModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden transform transition-all">
            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-900">Edit Subject Area</h3>
                <p class="text-xs text-gray-500 mt-0.5">Update category title.</p>
            </div>

            <form id="editForm" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Subject Area Name</label>
                    <input type="text" name="name" id="editNameInput" required class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs focus:outline-none focus:ring-1 focus:ring-[#11244E]">
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 mt-6">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-xl text-xs font-medium hover:bg-gray-50 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-[#11244E] text-white rounded-xl text-xs font-medium hover:bg-opacity-90 shadow-sm cursor-pointer">
                        Update Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Subject Area Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-sm mx-4 overflow-hidden transform transition-all">
            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <div class="flex items-center justify-center w-12 h-12 mx-auto bg-red-100 rounded-full mb-4">
                    <svg class="w-6 h-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 text-center">Delete Subject Area</h3>
                <p class="text-xs text-gray-500 mt-2 text-center">Are you sure you want to delete <span id="deleteNameDisplay" class="font-bold text-gray-800"></span>? This action cannot be undone.</p>
            </div>

            <form id="deleteForm" method="POST" class="p-6 pt-0">
                @csrf
                @method('DELETE')
                <div class="flex items-center justify-center gap-3 mt-6">
                    <button type="button" onclick="closeDeleteModal()" class="w-full px-4 py-2 border border-gray-300 text-gray-700 rounded-xl text-xs font-medium hover:bg-gray-50 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="w-full px-5 py-2 bg-red-600 text-white rounded-xl text-xs font-medium hover:bg-red-700 shadow-sm cursor-pointer">
                        Yes, Delete
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript Functions -->
    <script>
        // Open Add Modal
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }
        // Close Add Modal
        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
        }

        // Open Edit Modal
        function openEditModal(id, name) {
            const modal = document.getElementById('editModal');
            const form = document.getElementById('editForm');
            
            form.action = `/publication-director/subject-areas/${id}`;
            document.getElementById('editNameInput').value = name;

            modal.classList.remove('hidden');
        }
        // Close Edit Modal
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // Open Delete Modal
        function openDeleteModal(id, name) {
            const modal = document.getElementById('deleteModal');
            const form = document.getElementById('deleteForm');
            
            form.action = `/publication-director/subject-areas/${id}`;
            document.getElementById('deleteNameDisplay').innerText = name;
            
            modal.classList.remove('hidden');
        }
        // Close Delete Modal
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }

        // Document Ready (Auto hide success notifications)
        document.addEventListener('DOMContentLoaded', function() {
            const notification = document.getElementById('successNotification');
            if (notification) {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => {
                        notification.style.display = 'none';
                    }, 300);
                }, 800);
            }
        });
    </script>
</x-app-layout>