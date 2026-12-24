@extends('layouts.admin')

@section('title', 'User Management')
@section('page-title', 'Users')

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
        padding: 0.4rem 0.75rem !important; 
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
<div class="space-y-6">

    <!-- Bulk Actions & Quick Stats -->
    <div class="flex justify-between items-center">
        <div class="flex gap-2 items-center">
            <select id="bulk-action" class="bg-white border border-gray-300 text-gray-700 py-2 px-3 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-maroon">
                <option value="">Bulk Actions</option>
                <option value="approve">Approve & Verify</option>
                <option value="block">Block</option>
                <option value="suspend">Suspend</option>
                <option value="export">Export to CSV</option>
                <option value="delete">Delete</option>
            </select>
            <button id="apply-bulk" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-700 transition">Apply</button>
        </div>
        <div class="flex gap-2 items-center">
            <!-- Toggle Advanced Filters -->
            <button type="button" onclick="document.getElementById('advanced-filters').classList.toggle('hidden')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-50 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                Advanced Filters
            </button>
            <a href="{{ route('admin.users.create') }}" class="bg-maroon border border-maroon text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gold transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add New User
            </a>
        </div>
    </div>

    <!-- Advanced Filters -->
    <div id="advanced-filters" class="hidden bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
        <form id="filter-form" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">User Role</label>
                <select name="role" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <option value="">All Roles</option>
                    <option value="user">Registered Users</option>
                    <option value="admin">Administrators</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Status</label>
                <select name="status" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <option value="">All</option>
                    <option value="active">Active</option>
                    <option value="incomplete">Incomplete</option>
                    <option value="pending_verification">Pending Verification</option>
                    <option value="deactivated">Deactivated</option>
                    <option value="deletion_pending">Deletion Pending</option>
                    <option value="suspended">Suspended</option>
                    <option value="blocked">Banned / Blocked</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Gender</label>
                <select name="gender" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <option value="">All</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Verification</label>
                <select name="verification" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <option value="">All</option>
                    <option value="verified">Profile Verified</option>
                    <option value="unverified">Profile Unverified</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Fake Profiles</label>
                <select name="is_fake" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <option value="">All</option>
                    <option value="1">Marked as Fake</option>
                    <option value="0">Genuine</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-500 mb-1">Age Range</label>
                <div class="flex gap-2 items-center">
                    <input type="number" name="min_age" placeholder="Min" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <span class="text-gray-400">-</span>
                    <input type="number" name="max_age" placeholder="Max" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                </div>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-500 mb-1">Joined Date Range</label>
                <div class="flex gap-2 items-center">
                    <input type="date" name="start_date" value="" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                    <span class="text-gray-400">-</span>
                    <input type="date" name="end_date" value="" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm p-2">
                </div>
            </div>
            <div class="flex items-end justify-end gap-2 md:col-span-4 border-t border-gray-100 pt-4 mt-2">
                <button type="submit" class="flex-1 bg-maroon text-white font-semibold py-2 rounded-lg text-sm hover:bg-gold transition">Apply Filters</button>
                <button type="reset" id="reset-filters" class="flex-1 bg-gray-200 text-gray-700 font-semibold py-2 rounded-lg text-sm hover:bg-gray-300 transition">Reset</button>
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-5">
        <table id="users-table" class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-xs text-gray-500 uppercase tracking-wider">
                    <th class="px-4 py-3 w-10"><input type="checkbox" id="select-all" class="rounded border-gray-300 text-maroon focus:ring-maroon"></th>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Contact</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Joined</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td class="px-4 py-3"><input type="checkbox" class="user-checkbox rounded border-gray-300 text-maroon focus:ring-maroon" value="{{ $user->id }}"></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2.5">
                                @if($user->profile_photo)
                                    <img src="{{ $user->photo_url }}" class="w-8 h-8 rounded-full object-cover">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 shadow-sm border border-gray-200">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                                    </div>
                                @endif
                                <div>
                                    <div class="font-bold text-gray-800 flex items-center text-sm">
                                        <a href="{{ route('admin.users.show', $user->id) }}" class="hover:text-maroon transition-colors">{{ $user->name }}</a>
                                        @if($user->is_verified_profile)
                                            <svg class="w-3.5 h-3.5 text-gold inline ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                                        @endif
                                        @if($user->is_fake)
                                            <span class="ml-2 px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded-full">Fake</span>
                                        @endif
                                        @if($user->role && $user->role !== 'user')
                                            <span class="ml-2 px-2 py-0.5 bg-purple-100 text-purple-700 text-[11px] font-bold rounded-full uppercase">{{ $user->role }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500">ID: {{ $user->profile_id }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-sm">{{ $user->email }}</div>
                            <div class="text-xs text-gray-500">{{ $user->phone ?? 'No Phone' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $status = is_string($user->status) ? $user->status : ($user->status?->value ?? 'active');
                                $colors = [
                                    'active' => 'bg-green-100 text-green-700',
                                    'inactive' => 'bg-gray-100 text-gray-700',
                                    'blocked' => 'bg-red-100 text-red-700',
                                ];
                                $color = $colors[$status] ?? 'bg-gray-100 text-gray-700';
                            @endphp
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $color }}">{{ ucfirst($status) }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $user->created_at ? $user->created_at->format('M d, Y') : '' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.users.show', $user->id) }}" class="p-1.5 text-gray-500 hover:text-maroon transition-colors" title="View Details">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <a href="{{ route('admin.users.edit', $user->id) }}" class="p-1.5 text-gray-500 hover:text-blue-600 transition-colors" title="Edit Profile">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-6 text-gray-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div id="users-pagination" class="bg-white rounded-xl border border-gray-200 shadow-sm px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-3 mt-4">
            <div class="text-xs text-gray-500 font-medium">
                Showing <span class="font-bold text-gray-800">{{ $users->firstItem() ?? 0 }}</span> to <span class="font-bold text-gray-800">{{ $users->lastItem() ?? 0 }}</span> of <span class="font-bold text-gray-800">{{ $users->total() }}</span> users
            </div>
            <div>
                {{ $users->links() }}
            </div>
        </div>
    @endif

</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let table = $('#users-table').DataTable({
        processing: true,
        serverSide: true,
        pageLength: 20,
        lengthMenu: [[20, 40, 50, 100], [20, 40, 50, 100]],
        ajax: {
            url: "{{ route('admin.users.index') }}",
            data: function (d) {
                d.role = $('select[name=role]').val();
                d.status = $('select[name=status]').val();
                d.gender = $('select[name=gender]').val();
                d.verification = $('select[name=verification]').val();
                d.is_fake = $('select[name=is_fake]').val();
                d.min_age = $('input[name=min_age]').val();
                d.max_age = $('input[name=max_age]').val();
                d.start_date = $('input[name=start_date]').val();
                d.end_date = $('input[name=end_date]').val();
            }
        },
        initComplete: function() {
            $('#users-pagination').hide();
        },
        columns: [
            {data: 'checkbox', name: 'checkbox', orderable: false, searchable: false},
            {data: 'user', name: 'name'},
            {data: 'contact', name: 'email'},
            {data: 'status', name: 'status'},
            {data: 'joined', name: 'created_at'},
            {data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right'},
        ],
        order: [[4, 'desc']],
        language: { search: "_INPUT_", searchPlaceholder: "Search users..." },
    });

    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        table.draw();
    });

    $('#reset-filters').on('click', function(e) {
        e.preventDefault();
        $('#filter-form')[0].reset();
        $('select[name=role]').val('');
        $('select[name=status]').val('');
        $('select[name=gender]').val('');
        $('select[name=verification]').val('');
        $('select[name=is_fake]').val('');
        $('input[name=min_age]').val('');
        $('input[name=max_age]').val('');
        $('input[name=start_date]').val('');
        $('input[name=end_date]').val('');
        table.draw();
    });

    $('#select-all').on('click', function() {
        $('.user-checkbox').prop('checked', this.checked);
    });

    $('#apply-bulk').on('click', function() {
        let action = $('#bulk-action').val();
        if(!action) return alert('Select an action first');

        let ids = [];
        $('.user-checkbox:checked').each(function() {
            ids.push($(this).val());
        });

        if(ids.length === 0) return alert('Select at least one user');

        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to perform "${action}" on ${ids.length} users.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#8d1329',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, do it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ route('admin.users.bulk-action') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        action: action,
                        ids: ids
                    },
                    success: function(response) {
                        Swal.fire('Success!', response.success, 'success');
                        table.draw();
                        $('#select-all').prop('checked', false);
                    },
                    error: function(xhr) {
                        Swal.fire('Error!', xhr.responseJSON?.error || 'Something went wrong.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endsection
