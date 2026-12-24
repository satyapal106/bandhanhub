@extends('layouts.admin')

@section('title', 'Manage Countries')
@section('page-title', 'Countries Master Data')

@section('styles')
<style>
    /* DataTables Premium Styling Overrides */
    .dataTables_wrapper .dataTables_length {
        float: left !important;
        margin-bottom: 1.25rem !important;
        color: #0284c7 !important;
        font-size: 0.875rem !important;
    }
    .dataTables_wrapper .dataTables_length select {
        border: 1px solid #e2e8f0 !important; 
        border-radius: 0.375rem !important; 
        padding: 0.2rem 1.5rem 0.2rem 0.5rem !important;
        margin: 0 0.25rem !important;
        background-color: #ffffff !important; 
        color: #0284c7 !important;
        font-weight: 500 !important;
        outline: none;
        cursor: pointer;
    }
    .dataTables_wrapper .dataTables_filter {
        float: right !important;
        text-align: right !important;
        margin-bottom: 1.25rem !important;
    }
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e5e7eb !important; 
        border-radius: 9999px !important; 
        padding: 0.35rem 1rem 0.35rem 2.2rem !important; 
        font-size: 0.875rem !important;
        width: 250px !important;
        background-color: #f9fafb !important; 
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239ca3af'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'%3E%3C/path%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: 0.65rem center !important;
        background-size: 1rem 1rem !important;
        color: #4b5563 !important; 
        outline: none; transition: all 0.2s;
    }
    .dataTables_wrapper .dataTables_filter input:focus {
        border-color: #8d1329 !important; box-shadow: 0 0 0 2px rgba(141, 19, 41, 0.1) !important;
    }
    .dataTables_wrapper .dataTables_info {
        float: left !important;
        padding-top: 1.25rem !important;
        color: #64748b !important;
        font-size: 0.875rem !important;
    }
    .dataTables_wrapper .dataTables_paginate {
        float: right !important;
        padding-top: 1rem !important;
    }
    .dataTables_wrapper::after {
        content: "";
        display: table;
        clear: both;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 0.375rem !important; 
        margin: 0 0.15rem !important; 
        padding: 0.35rem 0.85rem !important;
        border: 1px solid transparent !important; 
        transition: all 0.2s !important;
        color: #475569 !important;
        font-size: 0.875rem !important;
        cursor: pointer;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current, 
    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: #8d1329 !important; 
        color: #ffffff !important; 
        border-color: #8d1329 !important; 
        font-weight: 600 !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover:not(.current) {
        background: #f1f5f9 !important; 
        color: #0f172a !important; 
        border-color: #cbd5e1 !important;
    }
        table.dataTable { border-collapse: collapse !important; border: 1px solid #e2e8f0 !important; width: 100% !important; }
    table.dataTable thead th, table.dataTable tbody td { 
        padding: 0.875rem 1rem !important; 
        border: 1px solid #e2e8f0 !important; 
        vertical-align: middle !important;
    }
    table.dataTable thead th { 
        background-color: #f8fafc !important; 
        color: #475569 !important; 
        font-weight: 600 !important; 
        text-transform: uppercase !important; 
        font-size: 0.75rem !important; 
        letter-spacing: 0.05em !important; 
        border-bottom-width: 1px !important; 
    }
    table.dataTable tbody td {
        color: #334155 !important; 
        font-size: 0.875rem !important;
    }
    table.dataTable tbody tr:hover td {
        background-color: #f8fafc !important;
    }
</style>
@endsection

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 overflow-x-auto">
    <div class="mb-6 flex justify-between items-center border-b border-gray-100 pb-4">
        <p class="text-gray-500 font-medium">Manage all countries available for user profiles.</p>
        <button onclick="openModal('add')" class="bg-maroon hover:bg-[#6b0e1f] text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow">
            + Add Country
        </button>
    </div>

    <!-- Filters Bar -->
    <div class="mb-6 bg-gray-50/80 border border-gray-100 p-4 rounded-xl shadow-sm">
        <form method="GET" action="{{ route('admin.master.countries.index') }}" id="countryFilterForm" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 items-end">
            <!-- Search Field -->
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Search</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search Name, Code, Phone..." class="w-full bg-white border border-gray-200 rounded-lg text-sm pl-9 pr-3 py-2 outline-none focus:border-maroon focus:ring-1 focus:ring-maroon transition-all shadow-sm">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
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
                @if(request()->hasAny(['search', 'status', 'sort', 'per_page']))
                <a href="{{ route('admin.master.countries.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm font-semibold transition-colors" title="Reset Filters">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>
    <table id="countriesTable" class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-600">
                <th class="p-4 font-semibold">ID</th>
                <th class="p-4 font-semibold">Name</th>
                <th class="p-4 font-semibold">Code</th>
                <th class="p-4 font-semibold">Phone Code</th>
                <th class="p-4 font-semibold">Sort Order</th>
                <th class="p-4 font-semibold">Active</th>
                <th class="p-4 font-semibold text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($countries as $country)
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="p-4 align-middle text-sm text-gray-700 font-medium">{{ $country->id }}</td>
                <td class="p-4 align-middle text-sm text-gray-900 font-semibold">{{ $country->name }}</td>
                <td class="p-4 align-middle text-sm text-gray-700">{{ $country->code ?? '-' }}</td>
                <td class="p-4 align-middle text-sm text-gray-700">{{ $country->phone_code ?? '-' }}</td>
                <td class="p-4 align-middle text-sm text-gray-700">{{ $country->sort_order }}</td>
                <td class="p-4 align-middle text-sm text-gray-700">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" class="sr-only peer" onchange="toggleStatus({{ $country->id }})" {{ $country->is_active ? 'checked' : '' }}>
                        <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                    </label>
                </td>
                <td class="p-4 align-middle text-sm text-right">
                    <div class="flex justify-end items-center gap-2">
                        <button class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-1.5 rounded-lg transition-colors shadow-sm" onclick="editCountry({{ $country->id }})" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <button class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-1.5 rounded-lg transition-colors shadow-sm" onclick="deleteCountry({{ $country->id }})" title="Delete">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if(method_exists($countries, 'hasPages') && $countries->hasPages())
        <div class="mt-4 pt-4 border-t border-gray-100">
            {{ $countries->links() }}
        </div>
    @endif
</div>

<!-- Modal -->
<div id="countryModal" class="fixed inset-0 z-50 hidden bg-black bg-opacity-50 flex items-center justify-center backdrop-blur-sm transition-opacity">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md transform transition-all p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 id="modalTitle" class="text-lg font-bold text-gray-800">Add Country</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form id="countryForm">
            <input type="hidden" id="country_id">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Country Name <span class="text-red-500">*</span></label>
                <input type="text" id="name" required placeholder="Enter country name" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm">
            </div>
            
            <div class="mb-4 flex gap-4">
                <div class="w-1/2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Code (e.g. IN)</label>
                    <input type="text" id="code" placeholder="e.g. IN" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm">
                </div>
                <div class="w-1/2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone Code (+91)</label>
                    <input type="text" id="phone_code" placeholder="e.g. +91" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm">
                </div>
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
        // Initialize DataTables if jQuery and DataTable are loaded
        if (window.jQuery && $.fn.DataTable && $('#countriesTable').length) {
            try {
                table = $('#countriesTable').DataTable({
                    paging: false,
                    info: false,
                    searching: false,
                    ordering: true
                });
            } catch(e) {
                console.warn('DataTable init warning:', e);
            }
        }

        const form = document.getElementById('countryForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                submitCountryForm();
            });
        }
    });

    function openModal(mode, data = null) {
        const form = document.getElementById('countryForm');
        if (form) form.reset();

        const countryIdInput = document.getElementById('country_id');
        if (countryIdInput) countryIdInput.value = '';

        const modalTitle = document.getElementById('modalTitle');
        if (modalTitle) modalTitle.textContent = mode === 'add' ? 'Add Country' : 'Edit Country';

        if (data) {
            if (countryIdInput) countryIdInput.value = data.id || '';
            const nameInput = document.getElementById('name');
            if (nameInput) nameInput.value = data.name || '';
            const codeInput = document.getElementById('code');
            if (codeInput) codeInput.value = data.code || '';
            const phoneCodeInput = document.getElementById('phone_code');
            if (phoneCodeInput) phoneCodeInput.value = data.phone_code || '';
            const sortOrderInput = document.getElementById('sort_order');
            if (sortOrderInput) sortOrderInput.value = data.sort_order ?? 0;
        }

        const modal = document.getElementById('countryModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeModal() {
        const modal = document.getElementById('countryModal');
        if (modal) modal.classList.add('hidden');
    }

    function submitCountryForm() {
        const idInput = document.getElementById('country_id');
        const id = idInput ? idInput.value : '';
        const url = id ? `/admin/master/countries/${id}` : `/admin/master/countries`;

        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        const nameVal = document.getElementById('name') ? document.getElementById('name').value : '';
        const codeVal = document.getElementById('code') ? document.getElementById('code').value : '';
        const phoneCodeVal = document.getElementById('phone_code') ? document.getElementById('phone_code').value : '';
        const sortOrderVal = document.getElementById('sort_order') ? document.getElementById('sort_order').value : '0';

        const formData = new FormData();
        formData.append('name', nameVal);
        formData.append('code', codeVal);
        formData.append('phone_code', phoneCodeVal);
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
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    html: err.message
                });
            } else {
                alert(err.message);
            }
        });
    }

    function editCountry(id) {
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        fetch(`/admin/master/countries/${id}/edit`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('Failed to fetch country details');
            return res.json();
        })
        .then(data => {
            openModal('edit', data);
        })
        .catch(err => {
            if (window.Swal) {
                Swal.fire('Error', err.message, 'error');
            } else {
                alert(err.message);
            }
        });
    }

    function deleteCountry(id) {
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
            if (confirm('Are you sure you want to delete this country?')) {
                performDelete(id);
            }
        }
    }

    function performDelete(id) {
        const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
        const token = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

        const formData = new FormData();
        formData.append('_method', 'DELETE');

        fetch(`/admin/master/countries/${id}`, {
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

        fetch(`/admin/master/countries/${id}/toggle-status`, {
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

