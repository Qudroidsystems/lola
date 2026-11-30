<?php

namespace App\Http\Controllers;

use App\Models\VariantValue;
use App\Models\Variation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VariantController extends Controller
{
    public function index()
    {
        $variations = Variation::with('values')->orderBy('name')->get();
        return view('variant.index', compact('variations'));
    }

    public function create() { return redirect()->route('variant.index'); }
    public function edit(string $id) { return redirect()->route('variant.index'); }
    public function show(string $id) { return redirect()->route('variant.index'); }

    /** Values arrive as a comma-separated string ("S, M, L") or an array. */
    private function values(Request $request): array
    {
        $raw = $request->input('values', []);
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }
        return collect($raw)->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        DB::transaction(function () use ($request) {
            $variation = Variation::create(['name' => $request->name]);
            foreach ($this->values($request) as $value) {
                VariantValue::create(['variant_id' => $variation->id, 'value' => $value]);
            }
        });
        return back()->with('success', 'Variant created.');
    }

    public function update(Request $request, string $id)
    {
        $request->validate(['name' => 'required|string|max:255']);
        $variation = Variation::with('values')->findOrFail($id);
        DB::transaction(function () use ($request, $variation) {
            $variation->update(['name' => $request->name]);
            $existing = $variation->values->pluck('value')->all();
            $new = $this->values($request);
            foreach (array_diff($new, $existing) as $value) {
                VariantValue::create(['variant_id' => $variation->id, 'value' => $value]);
            }
            VariantValue::where('variant_id', $variation->id)->whereIn('value', array_diff($existing, $new))->delete();
        });
        return back()->with('success', 'Variant updated.');
    }

    public function destroy(string $id)
    {
        $variation = Variation::find($id);
        if (!$variation) {
            return response()->json(['success' => false, 'message' => 'Variant not found.'], 404);
        }
        DB::transaction(function () use ($variation) {
            VariantValue::where('variant_id', $variation->id)->delete();
            $variation->delete();
        });
        return response()->json(['success' => true, 'message' => 'Variant deleted.']);
    }
}
