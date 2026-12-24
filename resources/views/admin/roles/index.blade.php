@extends('layouts.admin')

@section('title', 'Manage Roles')
@section('page-title', 'Roles & Permissions')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <p class="text-gray-500">Manage admin roles and their associated permissions.</p>
    <a href="{{ route('admin.roles.create') }}" class="bg-maroon hover:bg-[#6b0e1f] text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors shadow">
        + Create New Role
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-600">
                <th class="p-4 font-semibold">Role Name</th>
                <th class="p-4 font-semibold">Permissions</th>
                <th class="p-4 font-semibold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach($roles as $role)
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="p-4 font-medium text-gray-800">{{ $role->name }}</td>
                <td class="p-4">
                    <div class="flex flex-wrap gap-2">
                        @foreach($role->permissions as $permission)
                            <span class="px-2 py-1 bg-green-100 text-green-700 text-xs rounded-md">{{ $permission->name }}</span>
                        @endforeach
                        @if($role->permissions->isEmpty())
                            <span class="text-gray-400 text-sm italic">No permissions assigned</span>
                        @endif
                    </div>
                </td>
                <td class="p-4 text-right">
                    <a href="{{ route('admin.roles.edit', $role) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium mr-3">Edit</a>
                    @if($role->name !== 'Super Admin')
                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this role?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
                    </form>
                    @endif
                </td>
            </tr>
            @endforeach
            
            @if($roles->isEmpty())
            <tr>
                <td colspan="3" class="p-8 text-center text-gray-500">No roles found.</td>
            </tr>
            @endif
        </tbody>
    </table>
</div>
@endsection
