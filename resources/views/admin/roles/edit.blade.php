@extends('layouts.admin')

@section('title', 'Edit Role')
@section('page-title', 'Edit Role: ' . $role->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.roles.index') }}" class="text-sm text-gray-500 hover:text-maroon">&larr; Back to Roles</a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-3xl">
    <form action="{{ route('admin.roles.update', $role) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="mb-6">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Role Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" id="name" required class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm" value="{{ old('name', $role->name) }}" {{ $role->name === 'Super Admin' ? 'readonly bg-gray-100 cursor-not-allowed' : '' }}>
            @if($role->name === 'Super Admin')
                <p class="text-xs text-gray-500 mt-1">Super Admin name cannot be changed.</p>
            @endif
            @error('name')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-3">Assign Permissions</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 p-4 border border-gray-100 rounded-lg bg-gray-50">
                @foreach($permissions as $permission)
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="rounded border-gray-300 text-maroon shadow-sm focus:border-maroon focus:ring focus:ring-maroon focus:ring-opacity-50" {{ $role->hasPermissionTo($permission->name) ? 'checked' : '' }} {{ $role->name === 'Super Admin' ? 'disabled' : '' }}>
                        <span class="ml-2 text-sm text-gray-700">{{ str_replace('_', ' ', Str::title($permission->name)) }}</span>
                    </label>
                @endforeach
                @if($permissions->isEmpty())
                    <p class="text-gray-500 text-sm">No permissions available in the system yet.</p>
                @endif
            </div>
            @if($role->name === 'Super Admin')
                <p class="text-xs text-blue-600 mt-2">Super Admin automatically has all permissions.</p>
            @endif
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.roles.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm font-medium">Cancel</a>
            <button type="submit" class="px-4 py-2 bg-maroon text-white rounded-lg hover:bg-[#6b0e1f] transition-colors text-sm font-medium">Update Role</button>
        </div>
    </form>
</div>
@endsection

