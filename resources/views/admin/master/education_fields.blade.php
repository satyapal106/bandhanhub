@extends('layouts.admin')

@section('title', 'Manage Education Fields / Streams')
@section('page-title', 'Education Streams Master Data')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 overflow-x-auto">
    <div class="mb-6 flex justify-between items-center border-b border-gray-100 pb-4">
        <div>
            <h2 class="text-lg font-bold text-gray-800">Education Streams / Fields</h2>
            <p class="text-gray-500 text-xs mt-0.5">Manage Education Streams linked with Highest Education qualifications.</p>
        </div>
        <button onclick="openModal('add')" class="bg-maroon hover:bg-[#6b0e1f] text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow">
            + Add Education Stream
        </button>
    </div>

    <!-- Filters Bar -->
    <div class="mb-6 bg-gray-50/80 border border-gray-100 p-4 rounded-xl shadow-sm">
        <form method="GET" action="{{ route('admin.master.education-fields.index') }}" id="filterForm" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-4 items-end">
            <!-- Search Field -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Search</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Stream Name..." class="w-full bg-white border border-gray-200 rounded-lg text-sm pl-9 pr-3 py-2 outline-none focus:border-maroon focus:ring-1 focus:ring-maroon transition-all shadow-sm">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Filter by Highest Education -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Highest Education</label>
                <select name="qualification_id" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 rounded-lg text-sm px-3 py-2 outline-none focus:border-maroon focus:ring-1 focus:ring-maroon transition-all shadow-sm">
                    <option value="">All Educations</option>
                    @foreach($qualifications as $q)
                        <option value="{{ $q->id }}" {{ request('qualification_id') == $q->id ? 'selected' : '' }}>{{ $q->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 rounded-lg text-sm px-3 py-2 outline-none focus:border-maroon focus:ring-1 focus:ring-maroon transition-all shadow-sm">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>

            <!-- Sort By -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Sort By</label>
                <select name="sort" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 rounded-lg text-sm px-3 py-2 outline-none focus:border-maroon focus:ring-1 focus:ring-maroon transition-all shadow-sm">
                    <option value="sort_order" {{ request('sort') === 'sort_order' || !request('sort') ? 'selected' : '' }}>Sort Order</option>
                    <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Name (A to Z)</option>
                    <option value="name_desc" {{ request('sort') === 'name_desc' ? 'selected' : '' }}>Name (Z to A)</option>
                    <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Recently Added</option>
                </select>
            </div>

            <!-- Per Page Filter -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Per Page</label>
                <select name="per_page" onchange="this.form.submit()" class="w-full bg-white border border-gray-200 rounded-lg text-sm px-3 py-2 outline-none focus:border-maroon focus:ring-1 focus:ring-maroon transition-all shadow-sm">
                    <option value="10" {{ request('per_page', 10) == '10' ? 'selected' : '' }}>10 Per Page</option>
                    <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25 Per Page</option>
                    <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50 Per Page</option>
                    <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 Per Page</option>
                    <option value="250" {{ request('per_page') == '250' ? 'selected' : '' }}>250 Per Page</option>
                    <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All Records</option>
                </select>
            </div>

            <!-- Filter Actions -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 bg-maroon hover:bg-[#6b0e1f] text-white py-2 rounded-lg text-sm font-semibold transition-colors shadow flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter
                </button>
                @if(request()->hasAny(['search', 'qualification_id', 'status', 'sort', 'per_page']))
                <a href="{{ route('admin.master.education-fields.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm font-semibold transition-colors" title="Reset Filters">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <table id="educationFieldsTable" class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-600">
                <th class="p-4 font-semibold">ID</th>
                <th class="p-4 font-semibold">Stream Name</th>
                <th class="p-4 font-semibold">Highest Education</th>
                <th class="p-4 font-semibold">Sort Order</th>
                <th class="p-4 font-semibold">Active</th>
                <th class="p-4 font-semibold text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="p-4 align-middle text-sm text-gray-700 font-medium">{{ $item->id }}</td>
                <td class="p-4 align-middle text-sm text-gray-900 font-semibold">{{ $item->name }}</td>
                <td class="p-4 align-middle text-sm text-gray-700">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gold/10 text-maroon border border-gold/30">
                        {{ $item->qualification ? $item->qualification->name : 'All / General' }}
                    </span>
                </td>
                <td class="p-4 align-middle text-sm text-gray-700">{{ $item->sort_order }}</td>
                <td class="p-4 align-middle text-sm text-gray-700">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" onchange="toggleStatus({{ $item->id }})" {{ $item->is_active ? 'checked' : '' }}>
                        <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                    </label>
                </td>
                <td class="p-4 align-middle text-sm text-right">
                    <div class="flex justify-end items-center gap-2">
                        <button class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-1.5 rounded-lg transition-colors shadow-sm" onclick="editItem({{ $item->id }})" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <button class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-1.5 rounded-lg transition-colors shadow-sm" onclick="deleteItem({{ $item->id }})" title="Delete">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if(method_exists($items, 'hasPages') && $items->hasPages())
        <div class="mt-4 pt-4 border-t border-gray-100">
            {{ $items->links() }}
        </div>
    @endif
</div>

<!-- Modal -->
<div id="itemModal" class="fixed inset-0 z-50 hidden bg-black bg-opacity-50 flex items-center justify-center backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md transform transition-all p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="modalTitle" class="text-lg font-bold text-gray-800">Add Education Stream</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form id="itemForm">
            <input type="hidden" id="item_id">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Highest Education <span class="text-ink/40 font-normal">(Optional)</span></label>
                <select id="qualification_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm">
                    <option value="">Select Highest Education</option>
                    @foreach($qualifications as $q)
                        <option value="{{ $q->id }}">{{ $q->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Education Stream Name <span class="text-red-500">*</span></label>
                <input type="text" id="name" required placeholder="e.g. B.Tech (Computer Science)" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm">
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
                <input type="number" id="sort_order" placeholder="e.g. 1" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm" value="0">
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-maroon text-white rounded-lg hover:bg-[#6b0e1f]">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let table;

    document.addEventListener("DOMContentLoaded", function() {
        if (window.jQuery && $.fn.DataTable && $('#educationFieldsTable').length) {
            try {
                table = $('#educationFieldsTable').DataTable({
                    paging: false,
                    info: false,
                    searching: false,
                    ordering: true
                });
            } catch(e) {
                console.warn('DataTable init warning:', e);
            }
        }

        const form = document.getElementById('itemForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                submitForm();
            });
        }
    });

    function openModal(mode, data = null) {
        const form = document.getElementById('itemForm');
        if (form) form.reset();

        const idInput = document.getElementById('item_id');
        if (idInput) idInput.value = '';

        const modalTitle = document.getElementById('modalTitle');
        if (modalTitle) modalTitle.textContent = mode === 'add' ? 'Add Education Stream' : 'Edit Education Stream';

        const qualificationInput = document.getElementById('qualification_id');
        const nameInput = document.getElementById('name');
        const sortOrderInput = document.getElementById('sort_order');

        if (data) {
            if (idInput) idInput.value = data.id || '';
            if (qualificationInput) qualificationInput.value = data.qualification_id || '';
            if (nameInput) nameInput.value = data.name || '';
            if (sortOrderInput) sortOrderInput.value = data.sort_order ?? 0;
        } else {
            if (qualificationInput) qualificationInput.value = '';
            if (sortOrderInput) sortOrderInput.value = '0';
        }

        const modal = document.getElementById('itemModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeModal() {
        const modal = document.getElementById('itemModal');
        if (modal) modal.classList.add('hidden');
    }

    function submitForm() {
        const idInput = document.getElementById('item_id');
        const id = idInput ? idInput.value : '';
        const url = id ? `/admin/master/education-fields/${id}` : `/admin/master/education-fields`;

        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        const qualificationVal = document.getElementById('qualification_id') ? document.getElementById('qualification_id').value : '';
        const nameVal = document.getElementById('name') ? document.getElementById('name').value : '';
        const sortOrderVal = document.getElementById('sort_order') ? document.getElementById('sort_order').value : '0';

        const formData = new FormData();
        formData.append('qualification_id', qualificationVal);
        formData.append('name', nameVal);
        formData.append('sort_order', sortOrderVal);
        if (id) {
            formData.append('_method', 'PUT');
        }

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(async (response) => {
            const data = await response.json();
            if (!response.ok) {
                let msg = data.message || 'Something went wrong';
                if (data.errors) {
                    msg = Object.values(data.errors).flat().join('<br>');
                }
                throw new Error(msg);
            }
            return data;
        })
        .then((data) => {
            closeModal();
            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: data.success || 'Saved successfully.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                alert(data.success || 'Saved successfully.');
                location.reload();
            }
        })
        .catch((err) => {
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Error', html: err.message });
            } else {
                alert(err.message);
            }
        });
    }

    function editItem(id) {
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        fetch(`/admin/master/education-fields/${id}/edit`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('Failed to fetch details');
            return res.json();
        })
        .then(data => {
            openModal('edit', data);
        })
        .catch(err => {
            if (window.Swal) Swal.fire('Error', err.message, 'error');
            else alert(err.message);
        });
    }

    function deleteItem(id) {
        if (window.Swal) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    performDelete(id);
                }
            });
        } else {
            if (confirm('Are you sure you want to delete this item?')) {
                performDelete(id);
            }
        }
    }

    function performDelete(id) {
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        const formData = new FormData();
        formData.append('_method', 'DELETE');

        fetch(`/admin/master/education-fields/${id}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (window.Swal) {
                Swal.fire({ icon: 'success', title: 'Deleted!', text: data.success, timer: 1500, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                alert(data.success);
                location.reload();
            }
        })
        .catch(err => {
            if (window.Swal) Swal.fire('Error', 'Failed to delete record', 'error');
            else alert('Failed to delete record');
        });
    }

    function toggleStatus(id) {
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        const formData = new FormData();
        formData.append('_method', 'PATCH');

        fetch(`/admin/master/education-fields/${id}/toggle-status`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'success', title: data.success });
            }
        })
        .catch(err => {
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: 'error', title: 'Failed to update status' });
        });
    }
</script>
@endsection
