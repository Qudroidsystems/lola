<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** The signed-in customer's "My account" area. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isStaff() && !$request->boolean('shop')) {
            return redirect()->route('dashboard');
        }

        $orders = $user->orders()->withCount('items')->latest()->paginate(10);
        $stats = [
            'orders'   => $user->orders()->count(),
            'spent'    => (float) $user->orders()->where('payment_status', 'paid')->sum('total'),
            'open'     => $user->orders()->whereIn('status', ['pending', 'processing', 'shipped'])->count(),
            'wishlist' => method_exists($user, 'wishlistItems') ? $user->wishlistItems()->count() : 0,
        ];
        $billing = $user->billingAddress;

        return view('frontend.account.index', compact('user', 'orders', 'stats', 'billing'));
    }

    public function showOrder(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load(['items.product', 'histories']);
        return view('frontend.account.order', compact('order'));
    }

    public function cancelOrder(Request $request, Order $order, OrderService $orders)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        if ($order->isPaid() || $order->status !== 'pending') {
            return back()->with('error', 'This order can no longer be cancelled online. Please contact us.');
        }
        $orders->changeStatus($order, 'cancelled', 'Cancelled by customer', $request->user()->id);
        return back()->with('success', 'Your order has been cancelled.');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
        ]);
        $user->fill($data)->save();
        return back()->with('success', 'Your details were updated.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $rules = ['password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]];
        // Google-only accounts have a random password they never knew.
        if (!$user->google_id || $request->filled('current_password')) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        $data = $request->validateWithBag('password', $rules);
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        return back()->with('success', 'Your password has been changed.');
    }
}
