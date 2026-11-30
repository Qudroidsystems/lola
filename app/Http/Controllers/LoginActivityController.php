<?php

namespace App\Http\Controllers;

use App\Models\LoginActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Who signed in, where (shop / admin), how and from which device. */
class LoginActivityController extends Controller
{
    public function index(Request $request)
    {
        $q = LoginActivity::with('user.roles')->latest('id');

        if ($request->filled('area')) {
            $q->where('area', $request->area);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $term = '%' . trim($request->q) . '%';
            $q->where(fn ($w) => $w->where('email', 'like', $term)->orWhere('ip', 'like', $term)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
        }

        $activities = $q->paginate(30)->withQueryString();

        $since = now()->subDay();
        $stats = [
            'admin_today'    => LoginActivity::where('area', 'admin')->where('status', 'success')->where('created_at', '>=', $since)->count(),
            'shop_today'     => LoginActivity::where('area', 'shop')->where('status', 'success')->where('created_at', '>=', $since)->count(),
            'failed_today'   => LoginActivity::where('status', 'failed')->where('created_at', '>=', $since)->count(),
            'blocked_today'  => LoginActivity::where('status', 'blocked')->where('created_at', '>=', $since)->count(),
        ];
        $me = Auth::user();

        return view('users.login-activity', compact('activities', 'stats', 'me'));
    }
}
