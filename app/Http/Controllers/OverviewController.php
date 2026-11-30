<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/** Staff profile page (own profile, or another staff member's for admins). */
class OverviewController extends Controller
{
    public function show(Request $request, string $id)
    {
        $user = User::with('roles.permissions')->findOrFail($id);
        $isSelf = $user->id === $request->user()->id;
        abort_unless($isSelf || $request->user()->can('user-list') || $request->user()->can('user-edit'), 403);

        $roles = Role::whereNotIn('name', User::CUSTOMER_ROLES)
            ->when(!$request->user()->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'Super Admin'))
            ->orderBy('name')->get();
        $canManage = !$isSelf && $request->user()->can('user-edit') && (!$user->isSuperAdmin() || $request->user()->isSuperAdmin());
        $activity = class_exists(OrderStatusHistory::class)
            ? OrderStatusHistory::with('order:id,order_number')->where('user_id', $user->id)->latest()->take(10)->get()
            : collect();

        return view('users.overview', compact('user', 'isSelf', 'roles', 'activity', 'canManage'));
    }
}
