<x-app-layout>
    <!-- Main Container Wrapper -->
    <div class="max-w-[1200px] mx-auto w-full py-6 px-4 sm:px-6 lg:px-8 font-sans text-xs space-y-6">

        <!-- Success Flash Message Banner -->
        @if(session('success'))
            <div id="successNotification" class="p-4 bg-green-50 text-green-600 rounded-xl shadow-xs border border-green-200 transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif

        <!-- Validation Errors Banner -->
        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 text-red-800 px-5 py-4 shadow-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    <?php endforeach; ?>
                </ul>
            </div>
        @endif

        <!-- Header & Navigation Section -->
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-900 mb-2 transition">
                ← Back to Dashboard
            </a>
            <h1 class="text-xl font-bold text-[#11244E]">User Management</h1>
            <p class="text-xs text-gray-600 mt-0.5">Manage editorial workflow users — editors, reviewers, and production staff.</p>
        </div>

        <!-- Info Banner -->
        <div class="bg-blue-50/70 border border-blue-200 text-blue-800 px-5 py-4 rounded-2xl flex items-start gap-3 shadow-2xs">
            <svg class="w-5 h-5 text-blue-600 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-xs leading-relaxed">
                As Publication Director, you can manage EICs, editors, reviewers, TWG coordinators, and TWG members. Author accounts do not require an invite.
            </div>
        </div>

        <!-- Toolbar Section -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
            <!-- LIVE SEARCH INPUT -->
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" id="searchInput" autocomplete="off" class="w-full rounded-xl border-gray-300 text-xs pl-9 pr-3 py-2 shadow-xs focus:border-[#11244E] focus:ring-[#11244E]" placeholder="Search users...">
            </div>
            
            <!-- ADD NEW USER BUTTON -->
            <button type="button" onclick="openAddUserModal()" class="inline-flex items-center justify-center gap-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white px-4 py-2 rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                Add New User
            </button>
        </div>

        <!-- Table Container Section Wrapper -->
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-2xl bg-white overflow-hidden shadow-xs">
                <table class="w-full divide-y divide-gray-100 border-collapse table-auto" id="usersTable">
                    <thead>
                        <tr class="border-b border-gray-100 text-[11px] font-bold text-gray-400 uppercase tracking-wider bg-white">
                            <th class="px-6 py-3 text-center border-r border-gray-100">User</th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">Email</th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">Role</th>
                            <th class="px-6 py-3 text-center border-r border-gray-100">Status</th>
                            <th class="px-6 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 text-xs">
                        @forelse($staffMembers as $staff)
                            @php
                                $currentRole = $staff->getRoleNames()->first() ?? '';
                                $fullName = $staff->first_name . ' ' . $staff->last_name;
                                $isDeactivated = $staff->hasPermissionTo('deactivated');
                            @endphp
                            <tr class="hover:bg-gray-50 transition user-row" 
                                data-search="{{ strtolower($fullName . ' ' . $staff->email . ' ' . str_replace('_', ' ', $currentRole)) }}">
                                <td class="px-6 py-4 text-center border-r border-gray-100">
                                    <div class="flex items-center justify-center gap-2.5">
                                        <div class="flex-shrink-0 h-7 w-7 rounded-full bg-gray-100 flex items-center justify-center text-gray-700 font-bold text-[10px] uppercase border border-gray-200">
                                            {{ substr($staff->first_name, 0, 1) }}
                                        </div>
                                        <div class="font-bold text-gray-900">{{ $fullName }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-500 font-mono text-center border-r border-gray-100">{{ $staff->email }}</td>
                                <td class="px-6 py-4 text-center border-r border-gray-100">
                                    <span class="px-2.5 py-0.5 inline-flex text-[10px] font-bold bg-blue-100 text-blue-700 rounded-full uppercase border border-blue-200">
                                        {{ str_replace('_', ' ', $currentRole ?: 'None') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center border-r border-gray-100">
                                    @if($isDeactivated)
                                        <!-- Inactive Badge (Red) -->
                                        <span class="px-2.5 py-0.5 inline-flex items-center text-[10px] font-bold bg-red-100 text-red-700 rounded-full uppercase border border-red-200">
                                            <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7a4 4 0 11-8 0 4 4 0 018 0zM9 14a6 6 0 00-6 6v1h12v-1a6 6 0 00-6-6zM21 12h-6" /></svg>
                                            Inactive
                                        </span>
                                    @elseif($staff->password)
                                        <!-- Active Badge (Green) -->
                                        <span class="px-2.5 py-0.5 inline-flex items-center text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-full uppercase border border-emerald-200">
                                            <svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                            Active
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 inline-flex items-center text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full uppercase border border-amber-200">
                                            Pending
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-medium text-center">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <!-- EDIT BUTTON -->
                                        <button type="button" 
                                            onclick="openEditUserModal('{{ $staff->id }}', '{{ addslashes($fullName) }}', '{{ $staff->email }}', '{{ $currentRole }}')" 
                                            class="border border-gray-200 text-gray-700 hover:bg-gray-100 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition cursor-pointer">
                                            Edit
                                        </button>
                                        
                                        @if($isDeactivated)
                                            <!-- ACTIVATE BUTTON -->
                                            <button type="button"
                                                onclick="openActivateModal('{{ $staff->id }}', '{{ addslashes($fullName) }}')"
                                                class="border border-emerald-200 text-emerald-600 hover:bg-emerald-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition cursor-pointer">
                                                Activate
                                            </button>
                                        @else
                                            <!-- DEACTIVATE BUTTON -->
                                            <button type="button"
                                                onclick="openDeactivateModal('{{ $staff->id }}', '{{ addslashes($fullName) }}')"
                                                class="border border-red-200 text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-xl font-semibold inline-flex items-center transition cursor-pointer">
                                                Deactivate
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-xs text-gray-500">No users found.</td>
                            </tr>
                        @endforelse
                        
                        <!-- Row for 'No matching search' message -->
                        <tr id="noSearchMatchRow" class="hidden">
                            <td colspan="5" class="px-6 py-10 text-center text-xs text-gray-500">No matching users found for your search.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer Section with Divider Line -->
        <div class="px-2 space-y-3">
            <span id="userCountDisplay" class="text-xs font-medium text-gray-500 block">
                {{ $staffMembers->count() }} {{$staffMembers->count() == 1 ? 'user found' : 'users found' }}
            </span>
            
            <hr class="border-gray-200 my-2">
            <span class="text-xs text-gray-400 block">
                Showing editorial workflow users only
            </span>
        </div>

    </div>

    <!-- ADD NEW USER MODAL -->
    <!-- ADD NEW USER MODAL -->
    <div id="addUserModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden transform transition-all font-sans text-xs">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100">
                <h3 class="text-sm font-bold text-[#11244E]">Add New User</h3>
                <p class="text-[11px] text-gray-500 truncate mt-0.5">Create credentials for editorial workflow users.</p>
            </div>
            <form action="{{ route('publication-director.invite') }}" method="POST" class="p-5 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Full Name</label>
                    <div class="grid grid-cols-2 gap-3">
                        <input type="text" name="first_name" required placeholder="First Name" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                        <input type="text" name="last_name" required placeholder="Last Name" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email Address</label>
                    <input type="email" name="email" required placeholder="user@example.com" class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E]">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Role</label>
                    <select name="role" required class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E] bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ ucwords(str_replace('_', ' ', $role->name)) }}</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 mt-4">
                    <button type="button" onclick="closeAddUserModal()" class="inline-flex items-center px-3.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">Cancel</button>
                    <button type="submit" class="inline-flex items-center px-3.5 py-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">Create User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT USER MODAL -->
    <div id="editUserModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md mx-4 overflow-hidden transform transition-all font-sans text-xs">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100">
                <h3 class="text-sm font-bold text-[#11244E]">Edit User</h3>
                <p class="text-[11px] text-gray-500 truncate mt-0.5">Update user role assignment.</p>
            </div>

            <form id="editUserForm" method="POST" class="p-5 space-y-3">
                @csrf
                @method('PUT')

                <div class="p-3 bg-gray-50 border border-gray-200 rounded-xl flex items-center gap-3">
                    <div id="editUserInitial" class="w-8 h-8 rounded-full bg-[#11244E] text-white flex items-center justify-center font-bold text-xs uppercase"></div>
                    <div>
                        <h4 id="editUserName" class="text-xs font-bold text-gray-900"></h4>
                        <p id="editUserEmail" class="text-[11px] text-gray-500 font-mono"></p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Role</label>
                    <select name="role" id="editUserRoleSelect" required class="w-full rounded-xl border-gray-300 text-xs shadow-xs focus:border-[#11244E] focus:ring-[#11244E] bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ ucwords(str_replace('_', ' ', $role->name)) }}</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 mt-4">
                    <button type="button" onclick="closeEditUserModal()" class="inline-flex items-center px-3.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center px-3.5 py-1.5 bg-[#11244E] hover:bg-[#1E386B] text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DEACTIVATE USER MODAL -->
    <div id="deactivateUserModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-sm mx-4 overflow-hidden transform transition-all font-sans text-xs">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100 text-center">
                <div class="flex items-center justify-center w-10 h-10 mx-auto bg-red-100 rounded-full mb-3 text-red-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900">Deactivate User</h3>
                <p class="text-xs text-gray-500 mt-1">Are you sure you want to deactivate <span id="deactivateUserNameDisplay" class="font-bold text-gray-800"></span>?</p>
            </div>

            <form id="deactivateUserForm" method="POST" class="p-5">
                @csrf
                @method('DELETE')
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeDeactivateModal()" class="inline-flex items-center px-3.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center px-3.5 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Yes, Deactivate
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ACTIVATE USER MODAL -->
    <div id="activateUserModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-sm mx-4 overflow-hidden transform transition-all font-sans text-xs">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100 text-center">
                <div class="flex items-center justify-center w-10 h-10 mx-auto bg-emerald-100 rounded-full mb-3 text-emerald-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900">Activate User</h3>
                <p class="text-xs text-gray-500 mt-1">Are you sure you want to activate <span id="activateUserNameDisplay" class="font-bold text-gray-800"></span>?</p>
            </div>

            <form id="activateUserForm" method="POST" class="p-5">
                @csrf
                @method('PUT')
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeActivateModal()" class="inline-flex items-center px-3.5 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex items-center px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        Yes, Activate
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DELETE USER MODAL -->
    <div id="deleteUserModal" class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center hidden backdrop-blur-xs">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-sm mx-4 overflow-hidden transform transition-all">
            <div class="px-6 pt-6 pb-4 border-b border-gray-100">
                <div class="flex items-center justify-center w-12 h-12 mx-auto bg-red-100 rounded-full mb-4">
                    <svg class="w-6 h-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 text-center">Delete User Account</h3>
                <p class="text-sm text-gray-500 mt-2 text-center">Are you sure you want to permanently delete <span id="deleteUserNameDisplay" class="font-bold text-gray-800"></span>? This action cannot be undone.</p>
            </div>

            <form id="deleteUserForm" method="POST" class="p-6 pt-0">
                @csrf
                @method('DELETE')
                <div class="flex items-center justify-center gap-3 mt-6">
                    <button type="button" onclick="closeDeleteModal()" class="w-full px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="w-full px-5 py-2 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700 shadow-sm cursor-pointer">
                        Yes, Delete
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JAVASCRIPT FUNCTIONS -->
    <script>
        function openAddUserModal() {
            document.getElementById('addUserModal').classList.remove('hidden');
        }
        function closeAddUserModal() {
            document.getElementById('addUserModal').classList.add('hidden');
        }

        function openEditUserModal(id, name, email, role) {
            const modal = document.getElementById('editUserModal');
            const form = document.getElementById('editUserForm');
            const roleSelect = document.getElementById('editUserRoleSelect');
            
            form.action = `/publication-director/staff/${id}`;
            document.getElementById('editUserName').innerText = name;
            document.getElementById('editUserEmail').innerText = email;
            document.getElementById('editUserInitial').innerText = name.charAt(0) || 'U';

            let roleExists = Array.from(roleSelect.options).some(opt => opt.value === role);
            roleSelect.value = roleExists ? role : 'editor';

            modal.classList.remove('hidden');
        }
        function closeEditUserModal() {
            document.getElementById('editUserModal').classList.add('hidden');
        }

        function openDeactivateModal(id, name) {
            const modal = document.getElementById('deactivateUserModal');
            const form = document.getElementById('deactivateUserForm');
            
            form.action = `/publication-director/staff/${id}/deactivate`;
            document.getElementById('deactivateUserNameDisplay').innerText = name;
            
            modal.classList.remove('hidden');
        }
        function closeDeactivateModal() {
            document.getElementById('deactivateUserModal').classList.add('hidden');
        }

        function openActivateModal(id, name) {
            const modal = document.getElementById('activateUserModal');
            const form = document.getElementById('activateUserForm');
            
            form.action = `/publication-director/staff/${id}/activate`;
            document.getElementById('activateUserNameDisplay').innerText = name;
            
            modal.classList.remove('hidden');
        }
        function closeActivateModal() {
            document.getElementById('activateUserModal').classList.add('hidden');
        }

        function openDeleteModal(id, name) {
            const modal = document.getElementById('deleteUserModal');
            const form = document.getElementById('deleteUserForm');
            
            form.action = `/publication-director/staff/${id}`;
            document.getElementById('deleteUserNameDisplay').innerText = name;
            
            modal.classList.remove('hidden');
        }
        function closeDeleteModal() {
            document.getElementById('deleteUserModal').classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', function() {
            // AUTO HIDE SUCCESS NOTIFICATION
            const notification = document.getElementById('successNotification');
            if (notification) {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => {
                        notification.style.display = 'none';
                    }, 300);
                }, 800);
            }

            const searchInput = document.getElementById('searchInput');
            const userRows = document.querySelectorAll('.user-row');
            const noMatchRow = document.getElementById('noSearchMatchRow');
            const userCountDisplay = document.getElementById('userCountDisplay');

            if(searchInput) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.toLowerCase().trim();
                    let visibleCount = 0;

                    userRows.forEach(row => {
                        const searchData = row.getAttribute('data-search');
                        
                        if (searchData.includes(query)) {
                            row.style.display = ''; 
                            visibleCount++;
                        } else {
                            row.style.display = 'none'; 
                        }
                    });

                    if (visibleCount === 0) {
                        noMatchRow.classList.remove('hidden');
                    } else {
                        noMatchRow.classList.add('hidden');
                    }

                    const userText = visibleCount === 1 ? ' user found' : ' users found';
                    userCountDisplay.innerText = visibleCount + userText;
                });
            }
        });
    </script>
</x-app-layout>