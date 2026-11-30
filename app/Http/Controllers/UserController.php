<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/** Staff accounts (anyone with an admin-area role). */
class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:user-list|user-create|user-edit|user-delete', ['only' => ['index']]);
        $this->middleware('permission:user-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:user-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:user-delete', ['only' => ['destroy']]);
    }

    /** Roles the current user may hand out (only Super Admins can grant Super Admin). */
    private function staffRoles()
    {
        return Role::whereNotIn('name', User::CUSTOMER_ROLES)
            ->when(!auth()->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'Super Admin'))
            ->orderBy('name')->get();
    }

    private function guardSuperAdmin(Request $request, ?User $target, array $roles = [])
    {
        if ($request->user()->isSuperAdmin()) {
            return null;
        }
        if (in_array('Super Admin', $roles, true)) {
            return back()->with('error', 'Only a Super Admin can give someone the Super Admin role.');
        }
        if ($target && $target->isSuperAdmin()) {
            return back()->with('error', 'Only a Super Admin can change a Super Admin account.');
        }
        return null;
    }

    public function index(Request $request)
    {
        $q = User::staff()->with('roles');
        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if ($request->filled('role')) {
            $q->whereHas('roles', fn ($r) => $r->where('name', $request->role));
        }
        $users = $q->orderBy('name')->paginate(20)->withQueryString();
        $roles = $this->staffRoles();

        return view('users.index', compact('users', 'roles'));
    }

    public function create()
    {
        return redirect()->route('users.index');
    }

    public function show($id)
    {
        return redirect()->route('user.overview', $id);
    }

    public function edit($id)
    {
        return redirect()->route('user.overview', $id);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'phone'    => 'nullable|string|max:30',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'roles'    => 'required|array|min:1',
            'roles.*'  => ['string', Rule::exists('roles', 'name'), Rule::notIn(User::CUSTOMER_ROLES)],
        ]);

        if ($deny = $this->guardSuperAdmin($request, null, $data['roles'])) {
            return $deny;
        }

        $user = User::create([
            'name'     => $data['name'],
            'email'    => strtolower($data['email']),
            'phone'    => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role'     => 'admin',
        ]);
        $user->syncRoles($data['roles']);

        return back()->with('success', "{$user->name} can now sign in at " . route('admin.login') . '.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'    => 'nullable|string|max:30',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'roles'    => 'sometimes|array|min:1',
            'roles.*'  => ['string', Rule::exists('roles', 'name')],
            'is_active'=> 'sometimes|boolean',
        ]);

        if ($deny = $this->guardSuperAdmin($request, $user, $data['roles'] ?? [])) {
            return $deny;
        }

        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if ($request->has('is_active') && $user->id !== $request->user()->id) {
            $user->is_active = $request->boolean('is_active');
        }
        $user->save();

        if (isset($data['roles'])) {
            if ($user->id === $request->user()->id && $user->hasRole('Super Admin') && !in_array('Super Admin', $data['roles'], true)) {
                return back()->with('error', 'You cannot remove your own Super Admin role.');
            }
            $user->syncRoles($data['roles']);
        }

        return back()->with('success', 'Staff account updated.');
    }

    public function destroy(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found.'], 404);
        }
        if ($user->id === $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'You cannot delete your own account.'], 422);
        }
        if ($user->isSuperAdmin() && !$request->user()->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Only a Super Admin can delete a Super Admin.'], 403);
        }
        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return response()->json(['success' => false, 'message' => 'You cannot delete the last Super Admin.'], 422);
        }
        $user->delete();
        return response()->json(['success' => true, 'message' => 'Staff account deleted.']);
    }

    /** Any staff member can update their own name, email, phone and password. */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'            => 'nullable|string|max:30',
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password'         => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $user->fill(collect($data)->only(['name', 'email', 'phone'])->all());
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();
        return back()->with('success', 'Your profile was updated.');
    }
}
