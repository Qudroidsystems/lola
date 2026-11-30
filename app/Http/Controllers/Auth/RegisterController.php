<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Customer sign-up.
 */
class RegisterController extends Controller
{
    use RegistersUsers;

    public function showRegistrationForm()
    {
        return view('auth.customer.register');
    }

    protected function guard()
    {
        return \Illuminate\Support\Facades\Auth::guard('web');
    }

    protected function redirectTo()
    {
        return session()->pull('url.intended', route('account'));
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone'    => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms'    => ['accepted'],
        ], [
            'terms.accepted' => 'Please accept the terms to create an account.',
        ]);
    }

    protected function create(array $data)
    {
        $attributes = [
            'name'     => $data['name'],
            'email'    => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role'     => 'user',
        ];
        if (Schema::hasColumn('users', 'phone')) {
            $attributes['phone'] = $data['phone'] ?? null;
        }
        return User::create($attributes);
    }
}
