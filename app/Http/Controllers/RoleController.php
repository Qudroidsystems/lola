<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index', 'show']]);
        $this->middleware('permission:role-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy', 'removeuserrole']]);
        $this->middleware('permission:role-updateuserrole', ['only' => ['adduser', 'updateuserrole']]);
    }

    /** Permissions grouped by prefix: "user-list" → "user". */
    private function groupedPermissions()
    {
        return Permission::orderBy('name')->get()->groupBy(fn ($p) => $p->title ?: (str_contains($p->name, '-') ? \Illuminate\Support\Str::before($p->name, '-') : 'general'));
    }

    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('name')->get();
        $permissions = $this->groupedPermissions();
        return view('roles.index', compact('roles', 'permissions'));
    }

    public function create()
    {
        return redirect()->route('roles.index');
    }

    public function show($id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $users = User::role($role->name)->orderBy('name')->get();
        $candidates = User::staff()->whereDoesntHave('roles', fn ($q) => $q->where('name', $role->name))->orderBy('name')->get(['id', 'name', 'email']);
        $permissions = $this->groupedPermissions();
        return view('roles.show', compact('role', 'users', 'candidates', 'permissions'));
    }

    public function edit($id)
    {
        return redirect()->route('roles.show', $id);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:100|unique:roles,name',
            'badge'        => 'nullable|string|max:30',
            'permission'   => 'nullable|array',
            'permission.*' => 'exists:permissions,id',
        ]);
        $role = Role::create(['name' => $data['name'], 'badge' => $data['badge'] ?? null, 'guard_name' => 'web']);
        $role->syncPermissions(Permission::whereIn('id', $data['permission'] ?? [])->get());
        return redirect()->route('roles.show', $role)->with('success', 'Role created.');
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'badge'        => 'nullable|string|max:30',
            'permission'   => 'nullable|array',
            'permission.*' => 'exists:permissions,id',
        ]);
        if ($role->name === 'Super Admin' && !$request->user()->isSuperAdmin()) {
            return back()->with('error', 'Only a Super Admin can change the Super Admin role.');
        }
        if ($role->name === 'Super Admin' && $data['name'] !== 'Super Admin') {
            return back()->with('error', 'The Super Admin role cannot be renamed.');
        }
        $role->update(['name' => $data['name'], 'badge' => $data['badge'] ?? null]);
        $role->syncPermissions(Permission::whereIn('id', $data['permission'] ?? [])->get());
        return back()->with('success', 'Role saved.');
    }

    public function destroy($id)
    {
        $role = Role::find($id);
        if (!$role) {
            return response()->json(['success' => false, 'message' => 'Role not found.'], 404);
        }
        if ($role->name === 'Super Admin') {
            return response()->json(['success' => false, 'message' => 'The Super Admin role cannot be deleted.'], 422);
        }
        $role->delete();
        return response()->json(['success' => true, 'message' => 'Role deleted.']);
    }

    /** Legacy route kept for old links. */
    public function adduser($id)
    {
        return redirect()->route('roles.show', $id);
    }

    public function updateuserrole(Request $request)
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id', 'role_id' => 'required|exists:roles,id']);
        $role = Role::findOrFail($data['role_id']);
        if ($role->name === 'Super Admin' && !$request->user()->isSuperAdmin()) {
            return back()->with('error', 'Only a Super Admin can give someone the Super Admin role.');
        }
        User::findOrFail($data['user_id'])->assignRole($role->name);
        return back()->with('success', 'User added to ' . $role->name . '.');
    }

    public function removeuserrole(Request $request, $userid, $roleid)
    {
        $user = User::findOrFail($userid);
        $role = Role::findOrFail($roleid);
        if ($role->name === 'Super Admin' && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Only a Super Admin can change Super Admin membership.'], 403);
        }
        if ($user->id === $request->user()->id && $role->name === 'Super Admin') {
            return response()->json(['success' => false, 'message' => 'You cannot remove your own Super Admin role.'], 422);
        }
        $user->removeRole($role->name);
        return response()->json(['success' => true, 'message' => "{$user->name} removed from {$role->name}."]);
    }
}
