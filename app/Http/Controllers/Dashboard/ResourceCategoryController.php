<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ResourceCategory;
use Illuminate\Http\Request;

class ResourceCategoryController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view resourceCategories')->only('index');
        $this->middleware('permission:add resourceCategory')->only('store');
        $this->middleware('permission:edit resourceCategory')->only('update');
        $this->middleware('permission:delete resourceCategory')->only('destroy');
    }


    /**
     * Display a listing of the resource.
     */

    public function getAllResourceCategories()
    {
        $resourceCategories = ResourceCategory::all();
        return response()->json($resourceCategories);
    }


    public function index(Request $request)
    {
        $resourceCategories = ResourceCategory::withCount('resources')
            ->filter($request->all())
            ->paginate(10);
        return response()->json($resourceCategories);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
        ]);

        $resourceCategories = ResourceCategory::create($request->all());
        return response()->json([
            'message' => 'Resource Category created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $resourceCategories = ResourceCategory::findOrFail($id);
        return response()->json($resourceCategories);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $resourceCategories = ResourceCategory::findOrFail($id);
        $request->validate([
            'name' => 'sometimes|string|min:3|max:255',
        ]);

        $resourceCategories->update($request->all());
        return response()->json([
            'message' => 'Resource Category updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $resourceCategories = ResourceCategory::findOrFail($id);
        $resourceCategories->delete();
        return response()->json([
            'message' => 'Resource Category deleted successfully',
        ]);
    }
}
