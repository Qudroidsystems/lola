<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use App\Models\Permission;
use App\Models\Role;

/**
 * Role management — same flow as csskabba-portal's RoleController:
 * role cards → role detail (permissions + assigned users) → add users / bulk remove.
 * Super Admin is protected: only Super Admins can change it or its members.
 */
class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:View role|Create role|Update role|Delete role|Add user-role|Update user-role|Remove user-role', ['only' => ['index', 'show', 'getRoleUsers']]);
        $this->middleware('permission:Create role', ['only' => ['create', 'store']]);
        $this->middleware('permission:Update role', ['only' => ['edit', 'update']]);
        $this->middleware('permission:Delete role', ['only' => ['destroy']]);
        $this->middleware('permission:Add user-role|Update user-role', ['only' => ['adduser', 'updateuserrole']]);
        $this->middleware('permission:Remove user-role', ['only' => ['removeuserrole', 'bulkRemoveUsers']]);
    }

    private function guardSuperAdmin(Role $role): ?string
    {
        return $role->name === 'Super Admin' && !auth()->user()->isSuperAdmin()
            ? 'Only a Super Admin can change the Super Admin role or its members.'
            : null;
    }

    public function index(Request $request)
    {
        $pagetitle = 'Role Management';
        $roles = Role::whereNotIn('name', User::CUSTOMER_ROLES)->withCount('users')->with('permissions')->orderBy('name')->get();
        return view('roles.index', compact('roles', 'pagetitle'));
    }

    public function create()
    {
        return redirect()->route('roles.index');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name'         => ['required', 'string', 'max:100', 'unique:roles,name', Rule::notIn(User::CUSTOMER_ROLES)],
            'permission'   => 'required|array|min:1',
            'permission.*' => 'exists:permissions,id',
            'badge'        => 'nullable|string|max:40',
        ], ['permission.required' => 'Select at least one permission for this role.']);

        $role = Role::create(['name' => $request->input('name'), 'badge' => $request->input('badge'), 'guard_name' => 'web']);
        $role->syncPermissions(Permission::whereIn('id', $request->input('permission'))->get());

        return redirect()->route('roles.show', $role->id)->with('success', 'Role created successfully');
    }

    public function show($id)
    {
        $pagetitle = 'Role Management';
        $role = Role::with('permissions')->findOrFail($id);
        $rolePermissions = $role->permissions->sortBy('name');
        $usersWithRole = User::role($role->name)->orderBy('name')->get();
        $userRoleCount = $usersWithRole->count();
        $candidates = User::staff()->whereDoesntHave('roles', fn ($q) => $q->where('name', $role->name))->orderBy('name')->get();
        $customers = User::customers()->orderBy('name')->get(['id', 'name', 'email']);

        Session::put('role_url', request()->fullUrl());

        return view('roles.show', compact('role', 'rolePermissions', 'usersWithRole', 'userRoleCount', 'candidates', 'customers', 'pagetitle'));
    }

    public function edit($id)
    {
        return redirect()->route('roles.show', $id);
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        if ($msg = $this->guardSuperAdmin($role)) {
            return back()->with('error', $msg);
        }

        $this->validate($request, [
            'name'         => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'permission'   => 'required|array|min:1',
            'permission.*' => 'exists:permissions,id',
            'badge'        => 'nullable|string|max:40',
        ], ['permission.required' => 'Select at least one permission for this role.']);

        if ($role->name === 'Super Admin' && $request->input('name') !== 'Super Admin') {
            return back()->with('error', 'The Super Admin role cannot be renamed.');
        }

        $role->update(['name' => $request->input('name'), 'badge' => $request->input('badge')]);
        $role->syncPermissions(Permission::whereIn('id', $request->input('permission'))->get());

        return redirect(session('role_url', route('roles.show', $role->id)))->with('success', 'Role updated successfully');
    }

    /** Separate "add users" page (portal: roles.adduser). */
    public function adduser($id)
    {
        $pagetitle = 'Role Management';
        $role = Role::findOrFail($id);
        $users = User::staff()->whereDoesntHave('roles', fn ($q) => $q->where('name', $role->name))->orderBy('name')->get();
        $customers = User::customers()->orderBy('name')->get(['id', 'name', 'email']);
        return view('roles.adduser', compact('role', 'users', 'customers', 'pagetitle'));
    }

    /** Assign this role to one or more users. Giving a staff role to a shopper makes them staff. */
    public function updateuserrole(Request $request)
    {
        $this->validate($request, [
            'users'   => 'required|array|min:1',
            'users.*' => 'exists:users,id',
            'roleid'  => 'required|exists:roles,id',
        ], ['users.required' => 'Select at least one user.']);

        $role = Role::findOrFail($request->input('roleid'));
        if ($msg = $this->guardSuperAdmin($role)) {
            return back()->with('error', $msg);
        }

        $count = 0;
        foreach (User::whereIn('id', $request->input('users'))->get() as $user) {
            if (!$user->hasRole($role->name)) {
                $user->assignRole($role->name);
                $count++;
            }
            if (!in_array($role->name, User::CUSTOMER_ROLES, true) && $user->role !== 'admin') {
                $user->forceFill(['role' => 'admin'])->save();
            }
        }

        return redirect()->route('roles.show', $role->id)->with('success', "{$count} user(s) added to {$role->name}.");
    }

    public function removeuserrole(Request $request, $userid, $roleid): JsonResponse
    {
        $user = User::findOrFail($userid);
        $role = Role::findOrFail($roleid);
        if ($msg = $this->guardSuperAdmin($role)) {
            return response()->json(['success' => false, 'message' => $msg], 403);
        }
        if ($user->id === auth()->id() && $role->name === 'Super Admin') {
            return response()->json(['success' => false, 'message' => 'You cannot remove your own Super Admin role.'], 422);
        }
        $user->removeRole($role->name);
        return response()->json(['success' => true, 'message' => "{$user->name} was removed from {$role->name}."]);
    }

    public function bulkRemoveUsers(Request $request): JsonResponse
    {
        $request->validate([
            'role_id'          => 'required|exists:roles,id',
            'selected_users'   => 'required|array|min:1',
            'selected_users.*' => 'exists:users,id',
        ]);
        $role = Role::findOrFail($request->role_id);
        if ($msg = $this->guardSuperAdmin($role)) {
            return response()->json(['success' => false, 'message' => $msg], 403);
        }

        $removed = [];
        foreach (User::whereIn('id', $request->selected_users)->get() as $user) {
            if ($user->id === auth()->id() && $role->name === 'Super Admin') {
                continue;
            }
            if ($user->hasRole($role->name)) {
                $user->removeRole($role);
                $removed[] = $user->name;
            }
        }

        return $removed
            ? response()->json(['success' => true, 'message' => 'Removed ' . count($removed) . " user(s) from the {$role->name} role.", 'removed_count' => count($removed), 'removed_users' => $removed])
            : response()->json(['success' => false, 'message' => 'No users were removed. They may not have had this role.']);
    }

    /** AJAX: paginated users in a role (portal: roles.users). */
    public function getRoleUsers(Role $role, Request $request)
    {
        $users = $role->users()->orderBy('name')->paginate((int) $request->get('per_page', 10));
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'html'         => view('roles.partials.users_table_rows', compact('users', 'role'))->render(),
                'pagination'   => view('roles.partials.pagination', compact('users'))->render(),
                'total'        => $users->total(),
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
            ]);
        }
        return redirect()->route('roles.show', $role->id);
    }

    public function destroy(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        if ($role->name === 'Super Admin') {
            $msg = 'The Super Admin role cannot be deleted.';
            return $request->expectsJson() ? response()->json(['success' => false, 'message' => $msg], 422) : back()->with('error', $msg);
        }
        $name = $role->name;
        $role->delete();
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => "Role {$name} deleted."])
            : redirect()->route('roles.index')->with('success', "Role {$name} deleted successfully");
    }
}
