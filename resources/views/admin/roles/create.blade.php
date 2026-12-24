@extends('layouts.admin')

@section('title', 'Create Role')
@section('page-title', 'Create New Role')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.roles.index') }}" class="text-sm text-gray-500 hover:text-maroon">&larr; Back to Roles</a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-3xl">
    <form action="{{ route('admin.roles.store') }}" method="POST">
        @csrf
        
        <div class="mb-6">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Role Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" id="name" required class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-gray-800 bg-gray-50 focus:bg-white focus:border-maroon focus:ring-2 focus:ring-maroon/20 outline-none transition-all shadow-sm" placeholder="e.g. Content Editor" value="{{ old('name') }}">
            @error('name')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-3">Assign Permissions</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 p-4 border border-gray-100 rounded-lg bg-gray-50">
                @foreach($permissions as $permission)
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="rounded border-gray-300 text-maroon shadow-sm focus:border-maroon focus:ring focus:ring-maroon focus:ring-opacity-50" {{ (is_array(old('permissions')) && in_array($permission->name, old('permissions'))) ? 'checked' : '' }}>
                        <span class="ml-2 text-sm text-gray-700">{{ str_replace('_', ' ', Str::title($permission->name)) }}</span>
                    </label>
                @endforeach
                @if($permissions->isEmpty())
                    <p class="text-gray-500 text-sm">No permissions available in the system yet.</p>
                @endif
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.roles.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm font-medium">Cancel</a>
            <button type="submit" class="px-4 py-2 bg-maroon text-white rounded-lg hover:bg-[#6b0e1f] transition-colors text-sm font-medium">Create Role</button>
        </div>
    </form>
</div>
@endsection

