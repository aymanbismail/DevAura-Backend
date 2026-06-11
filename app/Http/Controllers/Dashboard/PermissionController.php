<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view permissions')->only('index');
        $this->middleware('permission:add permission')->only('store');
        $this->middleware('permission:edit permission')->only('update');
        $this->middleware('permission:delete permission')->only('destroy');
    }

    public function index()
    {
        $permissions = Permission::orderBy('name', 'asc')->paginate(12);
        return response()->json($permissions);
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
            'name' => 'required|string|max:255|unique:permissions,name',
        ]);

          Permission::create($request->all());
          return response()->json(['message' => 'Permission created successfully'], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $permissions = Permission::findOrFail($id);
        return response()->json($permissions);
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
                Rule::unique('permissions','name')->ignore($id)
            ]
            ]);
            $permissions = Permission::findOrFail($id);
            $permissions->update($request->all());
            return response()->json(['message' => 'Permission updated successfully'], 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $permissions = Permission::findOrFail($id);
        $permissions->delete();
        return response()->json(['message' => 'Permission deleted successfully'], 200);
    }
}
