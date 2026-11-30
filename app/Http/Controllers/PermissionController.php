<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Permission;

class PermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:View permission|Create permission|Update permission|Delete permission', ['only' => ['index', 'show']]);
        $this->middleware('permission:Create permission', ['only' => ['create', 'store']]);
        $this->middleware('permission:Update permission', ['only' => ['edit', 'update']]);
        $this->middleware('permission:Delete permission', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $pagetitle = 'Permission Management';
        $data = Permission::with('roles')->orderBy('title')->orderBy('name')->get();
        $groups = $data->pluck('title')->filter()->unique()->sort()->values();
        return view('permissions.index', compact('data', 'groups', 'pagetitle'));
    }

    public function create() { return redirect()->route('permissions.index'); }
    public function show($id) { return redirect()->route('permissions.index'); }
    public function edit($id) { return redirect()->route('permissions.index'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:100|unique:permissions,name',
            'title' => 'nullable|string|max:60',
        ]);
        Permission::create($data + ['guard_name' => 'web']);
        return redirect()->route('permissions.index')->with('success', 'Permission created successfully.');
    }

    public function update(Request $request, $id)
    {
        $permission = Permission::findOrFail($id);
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'title' => 'nullable|string|max:60',
        ]);
        $permission->update($data);
        return redirect()->route('permissions.index')->with('success', 'Permission updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Permission deleted.'])
            : redirect()->route('permissions.index')->with('success', 'Permission deleted successfully');
    }
}
