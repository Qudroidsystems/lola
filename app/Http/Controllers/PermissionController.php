<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:permission-list|permission-create|permission-edit|permission-delete', ['only' => ['index']]);
        $this->middleware('permission:permission-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:permission-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:permission-delete', ['only' => ['destroy']]);
    }

    public function index()
    {
        $permissions = Permission::withCount('roles')->with('roles:id,name')->orderBy('name')->get();
        return view('permissions.index', compact('permissions'));
    }

    public function create() { return redirect()->route('permissions.index'); }
    public function show($id) { return redirect()->route('permissions.index'); }
    public function edit($id) { return redirect()->route('permissions.index'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:100|regex:/^[a-z0-9_-]+$/|unique:permissions,name',
            'title' => 'nullable|string|max:60',
        ], ['name.regex' => 'Use lowercase letters, numbers and dashes, e.g. order-refund.']);
        Permission::create($data + ['guard_name' => 'web']);
        return back()->with('success', 'Permission created.');
    }

    public function update(Request $request, $id)
    {
        $permission = Permission::findOrFail($id);
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'title' => 'nullable|string|max:60',
        ]);
        $permission->update($data);
        return back()->with('success', 'Permission updated.');
    }

    public function destroy($id)
    {
        $permission = Permission::find($id);
        if (!$permission) {
            return response()->json(['success' => false, 'message' => 'Permission not found.'], 404);
        }
        $permission->delete();
        return response()->json(['success' => true, 'message' => 'Permission deleted.']);
    }
}
