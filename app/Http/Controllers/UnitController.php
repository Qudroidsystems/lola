<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::withCount('products')->orderBy('name')->get();
        return view('unit.index', compact('units'));
    }

    public function create() { return redirect()->route('unit.index'); }
    public function edit(string $id) { return redirect()->route('unit.index'); }
    public function show(string $id) { return redirect()->route('unit.index'); }

    private function rules(?int $id = null): array
    {
        return [
            'name'         => ['required', 'string', 'max:100', Rule::unique('units', 'name')->ignore($id)],
            'abbreviation' => ['nullable', 'string', 'max:20'],
            'description'  => ['nullable', 'string', 'max:255'],
        ];
    }

    public function store(Request $request)
    {
        Unit::create($request->validate($this->rules()));
        return back()->with('success', 'Unit created.');
    }

    public function update(Request $request, string $id)
    {
        $unit = Unit::findOrFail($id);
        $unit->update($request->validate($this->rules($unit->id)));
        return back()->with('success', 'Unit updated.');
    }

    public function destroy(string $id)
    {
        $unit = Unit::find($id);
        if (!$unit) {
            return response()->json(['success' => false, 'message' => 'Unit not found.'], 404);
        }
        $unit->products()->detach();
        $unit->delete();
        return response()->json(['success' => true, 'message' => 'Unit deleted.']);
    }
}
