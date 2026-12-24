<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    /**
     * Display a listing of the roles.
     */
    public function index()
    {
        $roles = Role::with('permissions')->get();
        return view('admin.roles.index', compact('roles'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        $permissions = Permission::all();
        return view('admin.roles.create', compact('permissions'));
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request)
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admins can manage roles and permissions.');
        }

        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'array'
        ]);

        $role = Role::create(['name' => $request->name]);
        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        activity()->performedOn($role)->causedBy(auth()->user())->log("Created role {$role->name}");

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admins can manage roles and permissions.');
        }

        $permissions = Permission::all();
        return view('admin.roles.edit', compact('role', 'permissions'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role)
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admins can manage roles and permissions.');
        }

        $request->validate([
            'name' => 'required|unique:roles,name,' . $role->id,
            'permissions' => 'array'
        ]);

        // Prevent renaming protected system roles
        if (in_array($role->name, ['Super Admin', 'Admin', 'User']) && $request->name !== $role->name) {
            return back()->with('error', 'System role names cannot be renamed.');
        }

        $role->update(['name' => $request->name]);
        
        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        } else {
            $role->syncPermissions([]);
        }

        activity()->performedOn($role)->causedBy(auth()->user())->log("Updated role {$role->name}");

        return redirect()->route('admin.roles.index')->with('success', 'Role updated successfully.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role)
    {
        if (!auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admins can manage roles and permissions.');
        }

        if (in_array($role->name, ['Super Admin', 'Admin', 'User'])) {
            return redirect()->route('admin.roles.index')->with('error', 'System roles cannot be deleted.');
        }

        $roleName = $role->name;
        $role->delete();

        activity()->causedBy(auth()->user())->log("Deleted role {$roleName}");

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }
}
