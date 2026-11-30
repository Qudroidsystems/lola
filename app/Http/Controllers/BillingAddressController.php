<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BillingAddressController extends Controller
{
    public function edit()
    {
        return redirect()->to(route('account') . '#address');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'street' => 'required|string|max:255',
            'city'   => 'required|string|max:100',
            'state'  => 'required|string|max:100',
            'zip'    => 'nullable|string|max:20',
            'phone'  => 'nullable|string|max:30',
        ]);
        $data['zip'] = $data['zip'] ?? '';
        $data['phone'] = $data['phone'] ?? ($request->user()->phone ?? '');
        $request->user()->billingAddress()->updateOrCreate(['user_id' => $request->user()->id], $data);
        return redirect()->to(route('account') . '#address')->with('success', 'Address saved.');
    }
}
