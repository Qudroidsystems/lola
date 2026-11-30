<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index()
    {
        $warehouses = Warehouse::withCount('products')->orderBy('name')->get();
        return view('store.index', compact('warehouses'));
    }

    public function create() { return redirect()->route('store.index'); }
    public function edit(string $id) { return redirect()->route('store.index'); }
    public function show(string $id) { return redirect()->route('store.index'); }

    private function rules(?int $id = null): array
    {
        return [
            'name'     => ['required', 'string', 'max:255', Rule::unique('warehouses', 'name')->ignore($id)],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'status'   => ['required', 'in:Active,Inactive'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['capacity'] = $data['capacity'] ?? 0;
        Warehouse::create($data);
        return back()->with('success', 'Store created.');
    }

    public function update(Request $request, string $id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $data = $request->validate($this->rules($warehouse->id));
        $data['capacity'] = $data['capacity'] ?? 0;
        $warehouse->update($data);
        return back()->with('success', 'Store updated.');
    }

    public function destroy(string $id)
    {
        $warehouse = Warehouse::find($id);
        if (!$warehouse) {
            return response()->json(['success' => false, 'message' => 'Store not found.'], 404);
        }
        $warehouse->delete();
        return response()->json(['success' => true, 'message' => 'Store deleted.']);
    }
}
