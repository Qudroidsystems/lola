<?php

namespace App\Http\Controllers;

use App\Support\Store;
use Illuminate\Http\Request;

/** Shopper picks which currency prices are shown (and charged) in. */
class CurrencyController extends Controller
{
    public function switch(Request $request)
    {
        $code = strtoupper((string) $request->input('currency'));

        if (in_array($code, Store::enabledCurrencies(), true)) {
            $request->session()->put('currency', $code);
        }

        if ($request->expectsJson()) {
            return response()->json(['currency' => Store::displayCurrency()]);
        }

        // Back to the page they were on (same site only).
        $back = url()->previous();
        $sameSite = $back && parse_url($back, PHP_URL_HOST) === $request->getHost();

        return redirect($sameSite ? $back : route('shop'));
    }
}
