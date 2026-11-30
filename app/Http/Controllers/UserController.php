<?php

namespace App\Http\Controllers;

use App\Exports\StaffUserBatchTemplateExport;
use App\Imports\StaffUsersImport;
use App\Models\BioModel;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Role;

/**
 * Staff user management — same structure as csskabba-portal's UserController
 * (AJAX create / update / delete, overview, profile settings, Excel staff import),
 * without the school/student parts. Shoppers are managed under Customers.
 */
class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:View user|Create user|Update user|Delete user', ['only' => ['index']]);
        $this->middleware('permission:Create user', ['only' => ['create', 'store', 'generateStaffTemplate', 'importStaffUsers']]);
        $this->middleware('permission:Update user', ['only' => ['edit', 'update']]);
        $this->middleware('permission:Delete user', ['only' => ['destroy']]);
    }

    // ------------------------------------------------------------------ helpers

    /** Roles the signed-in user may hand out (only Super Admins can grant Super Admin). */
    private function assignableRoles()
    {
        return Role::whereNotIn('name', User::CUSTOMER_ROLES)
            ->when(!auth()->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'Super Admin'))
            ->orderBy('name')->get();
    }

    /** Returns an error message when the action would touch Super Admin rights without being one. */
    private function superAdminBlock(?User $target, array $roles = []): ?string
    {
        if (auth()->user()->isSuperAdmin()) {
            return null;
        }
        if (in_array('Super Admin', $roles, true)) {
            return 'Only a Super Admin can give someone the Super Admin role.';
        }
        if ($target && $target->isSuperAdmin()) {
            return 'Only a Super Admin can change a Super Admin account.';
        }
        return null;
    }

    private function userPayload(User $user, ?string $plainPassword = null): array
    {
        return [
            'id'           => $user->id,
            'name'         => $user->name,
            'email'        => $user->email,
            'roles'        => $user->roles->pluck('name')->toArray(),
            'phone_number' => $user->phone,
            'password'     => $plainPassword,
        ];
    }

    private function fail(string $message, int $status = 422, array $errors = []): JsonResponse
    {
        return response()->json(array_filter(['success' => false, 'message' => $message, 'errors' => $errors ?: null]), $status);
    }

    // ------------------------------------------------------------------ list / CRUD

    public function index(Request $request)
    {
        $pagetitle = 'User Management';
        $data = User::staff()->with('roles')->latest()->get();
        $roles = $this->assignableRoles()->pluck('name', 'name')->toArray();

        $role_counts = [];
        foreach (Role::whereNotIn('name', User::CUSTOMER_ROLES)->orderBy('name')->get() as $role) {
            $role_counts[$role->name] = $data->filter(fn ($u) => $u->roles->contains('name', $role->name))->count();
        }
        arsort($role_counts);
        $active = $data->where('is_active', true)->count();
        $neverSignedIn = $data->whereNull('last_login_at')->count();

        return view('users.index', compact('data', 'roles', 'role_counts', 'pagetitle', 'active', 'neverSignedIn'));
    }

    public function create()
    {
        return redirect()->route('users.index');
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name'                  => 'required|string|max:255',
                'email'                 => 'required|email|max:255|unique:users,email',
                'password'              => ['required', 'confirmed', Password::min(8)],
                'roles'                 => 'required|array|min:1',
                'roles.*'               => ['string', Rule::exists('roles', 'name'), Rule::notIn(User::CUSTOMER_ROLES)],
                'phone_number'          => 'nullable|string|max:30',
            ]);
        } catch (ValidationException $e) {
            return $this->fail(collect($e->errors())->flatten()->first() ?: 'Validation failed', 422, $e->errors());
        }

        if ($msg = $this->superAdminBlock(null, $validated['roles'])) {
            return $this->fail($msg, 403);
        }

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => strtolower($validated['email']),
            'phone'    => $validated['phone_number'] ?? null,
            'password' => Hash::make($validated['password']),
            'role'     => 'admin',
        ]);
        $user->syncRoles($validated['roles']);
        BioModel::updateOrCreate(['user_id' => $user->id], [
            'firstname' => explode(' ', $user->name)[0] ?? $user->name,
            'lastname'  => explode(' ', $user->name, 2)[1] ?? '',
            'phone'     => $user->phone,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully. They can sign in at ' . route('admin.login'),
            'user'    => $this->userPayload($user->fresh('roles'), $validated['password']),
        ], 201);
    }

    /** User overview (portal: users.show). */
    public function show($id)
    {
        $pagetitle = 'User Overview';
        $user = User::with(['roles.permissions', 'bio'])->findOrFail($id);
        abort_unless($user->id === auth()->id() || auth()->user()->can('View user') || auth()->user()->can('Update user'), 403);

        $userbio = $user->bio;
        $activity = OrderStatusHistory::with('order:id,order_number')->where('user_id', $user->id)->latest()->take(15)->get();

        return view('users.overview', compact('user', 'userbio', 'activity', 'pagetitle'));
    }

    public function edit($id)
    {
        return redirect()->route('users.settings', $id);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = User::findOrFail($id);

        try {
            $validated = $request->validate([
                'name'         => 'required|string|max:255',
                'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
                'password'     => ['nullable', 'confirmed', Password::min(8)],
                'roles'        => 'required|array|min:1',
                'roles.*'      => ['string', Rule::exists('roles', 'name')],
                'phone_number' => 'nullable|string|max:30',
                'is_active'    => 'sometimes|boolean',
            ]);
        } catch (ValidationException $e) {
            return $this->fail(collect($e->errors())->flatten()->first() ?: 'Validation failed', 422, $e->errors());
        }

        if ($msg = $this->superAdminBlock($user, $validated['roles'])) {
            return $this->fail($msg, 403);
        }
        if ($user->id === auth()->id() && $user->isSuperAdmin() && !in_array('Super Admin', $validated['roles'], true)) {
            return $this->fail('You cannot remove your own Super Admin role.');
        }

        $user->fill([
            'name'  => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone_number'] ?? $user->phone,
        ]);
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        if ($request->has('is_active') && $user->id !== auth()->id()) {
            $user->is_active = $request->boolean('is_active');
        }
        $user->save();
        $user->syncRoles($validated['roles']);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'user'    => $this->userPayload($user->fresh('roles'), $validated['password'] ?? null),
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $user = User::find($id);
        if (!$user) {
            return $this->fail('User not found.', 404);
        }
        if ($user->id === auth()->id()) {
            return $this->fail('You cannot delete your own account.');
        }
        if ($msg = $this->superAdminBlock($user)) {
            return $this->fail('Only a Super Admin can delete a Super Admin.', 403);
        }
        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return $this->fail('You cannot delete the last Super Admin.');
        }
        if ($user->orders()->exists()) {
            // Keep order history intact: remove admin access instead of deleting.
            $user->syncRoles([]);
            $user->forceFill(['is_active' => false, 'role' => 'user'])->save();
            return response()->json(['success' => true, 'message' => "{$user->name} has orders on record, so their staff access was removed and the account disabled instead of deleted."]);
        }

        BioModel::where('user_id', $user->id)->delete();
        $user->roles()->detach();
        $user->delete();

        return response()->json(['success' => true, 'message' => 'User deleted successfully']);
    }

    public function roles(): JsonResponse
    {
        return response()->json(['roles' => $this->assignableRoles()->pluck('name')->all()]);
    }

    // ------------------------------------------------------------------ profile settings (portal: users.settings)

    private function profileTarget($id): User
    {
        $user = User::with(['roles', 'bio'])->findOrFail($id);
        $me = auth()->user();
        $allowed = $user->id === $me->id || ($me->can('Update user') && (!$user->isSuperAdmin() || $me->isSuperAdmin()));
        abort_unless($allowed, 403);
        return $user;
    }

    public function settings($id)
    {
        $pagetitle = 'Profile Settings';
        $user = $this->profileTarget($id);
        $userbio = $user->bio;
        return view('users.settings', compact('user', 'userbio', 'pagetitle'));
    }

    public function updateInfo(Request $request)
    {
        $user = $this->profileTarget($request->input('id', auth()->id()));
        $data = $request->validate([
            'fname'         => 'required|string|max:100',
            'lname'         => 'required|string|max:100',
            'oname'         => 'nullable|string|max:100',
            'phone'         => 'nullable|string|max:30',
            'gender'        => 'nullable|in:male,female,other',
            'maritalstatus' => 'nullable|string|max:30',
            'nationality'   => 'nullable|string|max:60',
            'dob'           => 'nullable|date',
            'address'       => 'nullable|string|max:255',
        ]);

        BioModel::updateOrCreate(['user_id' => $user->id], [
            'firstname'     => $data['fname'],
            'lastname'      => $data['lname'],
            'othernames'    => $data['oname'] ?? null,
            'phone'         => $data['phone'] ?? null,
            'gender'        => $data['gender'] ?? null,
            'maritalstatus' => $data['maritalstatus'] ?? null,
            'nationality'   => $data['nationality'] ?? null,
            'dob'           => $data['dob'] ?? null,
            'address'       => $data['address'] ?? null,
        ]);
        $user->forceFill([
            'name'  => trim($data['fname'] . ' ' . $data['lname']),
            'phone' => $data['phone'] ?? $user->phone,
        ])->save();

        return back()->with('success', 'Personal information updated.');
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $user = $this->profileTarget($request->input('id', auth()->id()));
        $request->validate(
            ['avatar' => 'required|image|mimes:' . \App\Support\Uploads::IMAGE_MIMES . '|max:' . \App\Support\Uploads::maxKilobytes()],
            \App\Support\Uploads::messages('avatar')
        );

        $path = \App\Support\Uploads::image($request->file('avatar'), 'avatars', 600);
        $old = $user->avatar;
        $user->forceFill(['avatar' => $path])->save();
        \App\Support\Uploads::delete($old);

        return response()->json(['success' => true, 'message' => 'Profile picture updated.', 'avatar_url' => $user->avatar_url]);
    }

    public function updateEmail(Request $request): JsonResponse
    {
        $user = $this->profileTarget($request->input('userid', auth()->id()));
        try {
            $data = $request->validate([
                'emailaddress' => ['required', 'email', 'max:255', 'confirmed', Rule::unique('users', 'email')->ignore($user->id)],
            ], ['emailaddress.confirmed' => 'The two email addresses do not match.']);
        } catch (ValidationException $e) {
            return $this->fail(collect($e->errors())->flatten()->first());
        }
        $user->forceFill(['email' => strtolower($data['emailaddress'])])->save();
        return response()->json(['success' => true, 'message' => 'Email updated to ' . $user->email . '.']);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $this->profileTarget($request->input('userid', auth()->id()));
        $rules = ['password' => ['required', 'confirmed', Password::min(8)]];
        if ($user->id === auth()->id()) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        try {
            $data = $request->validate($rules, ['current_password.current_password' => 'Your current password is incorrect.']);
        } catch (ValidationException $e) {
            return $this->fail(collect($e->errors())->flatten()->first());
        }
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        return response()->json(['success' => true, 'message' => 'Password updated successfully.']);
    }

    // ------------------------------------------------------------------ Excel staff import (portal feature)

    public function generateStaffTemplate(Request $request)
    {
        $request->validate([
            'rows' => 'nullable|integer|min:1|max:200',
            'role' => ['nullable', 'string', Rule::exists('roles', 'name')],
        ]);
        $role = $request->input('role') ?: ($this->assignableRoles()->firstWhere('name', 'Sales Assistant')->name ?? $this->assignableRoles()->first()->name ?? 'Staff');
        if ($msg = $this->superAdminBlock(null, [$role])) {
            abort(403, $msg);
        }

        return Excel::download(
            new StaffUserBatchTemplateExport((int) $request->input('rows', 30), $role),
            'Staff_Users_Batch_Template_' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function importStaffUsers(Request $request): JsonResponse
    {
        try {
            $request->validate(['filesheet' => 'required|file|mimes:xlsx,xls,csv|max:10240']);
        } catch (ValidationException $e) {
            return $this->fail('Validation failed', 422, $e->errors());
        }

        try {
            $allowed = $this->assignableRoles()->pluck('name')->all();
            $import = new StaffUsersImport($allowed);
            Excel::import($import, $request->file('filesheet'));

            $created = $import->getCreated();
            $skipped = $import->getSkipped();
            $message = count($created) . ' staff user(s) created successfully.';
            if ($skipped) {
                $message .= ' ' . count($skipped) . ' row(s) skipped.';
            }

            return response()->json([
                'success'       => true,
                'message'       => $message,
                'created'       => $created,
                'skipped'       => $skipped,
                'failures'      => collect($import->failures())->map(fn ($f) => ['row' => $f->row(), 'attribute' => $f->attribute(), 'errors' => $f->errors()])->values(),
                'created_count' => count($created),
                'skipped_count' => count($skipped),
            ]);
        } catch (\Throwable $e) {
            Log::error('Staff user import failed: ' . $e->getMessage());
            return $this->fail('Import failed: ' . $e->getMessage(), 500);
        }
    }
}
