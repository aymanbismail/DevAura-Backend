<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view roles')->only('index');
        $this->middleware('permission:add role')->only('store');
        $this->middleware('permission:edit role')->only('update');
        $this->middleware('permission:delete role')->only('destroy');
    }
    public function index()
    {
        $roles = Role::with('permissions')->latest()->paginate(6);
        return response()->json($roles);
    }


    public function getPermissions()
    {
        $permissions = Permission::orderBy('name', 'asc')->get();
        return response()->json($permissions);
    }


    public function getPermissionsForEdit($id)
    {
        $roles = Role::findOrFail($id);
        $hasPermissions = $roles->permissions->pluck('name');
        $permissions = Permission::orderBy('name', 'asc')->get();
        return response()->json([
            'permissions' => $permissions,
            'hasPermissions' => $hasPermissions,
            'roles' => $roles
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'unique:roles,name',
                'max:255'
            ]
        ]);
        $role = Role::create($request->all());
        $role->syncPermissions($request->permissions ?? []);
        return response()->json(['message' => 'Role created successfully'], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $roles = Role::findOrFail($id);
        return response()->json($roles);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->ignore($id)
            ]
        ]);
        $role = Role::findOrFail($id);
        $role->update($request->all());
        $role->syncPermissions($request->permissions ?? []);
        return response()->json(['message' => 'Role updated successfully'], 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        $role->delete();
        return response()->json(['message' => 'Role deleted successfully'], 200);
    }
}
