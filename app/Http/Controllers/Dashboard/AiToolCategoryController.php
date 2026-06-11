<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AiToolCategory;
use Illuminate\Http\Request;

class AiToolCategoryController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view aiCategories')->only('index');
        $this->middleware('permission:add aiCategory')->only('store');
        $this->middleware('permission:edit aiCategory')->only('update');
        $this->middleware('permission:delete aiCategory')->only('destroy');
    }

    /**
     * Display a listing of the resource.
     */

    public function getAllAiCategories()
    {
        $aiCategoies = AiToolCategory::all();
        return response()->json($aiCategoies);
    }

    public function index(Request $request)
    {
        $aiCategories = AiToolCategory::withCount('aiTools')
            ->filter($request->all())
            ->paginate(10);
        return response()->json($aiCategories);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
        ]);

        $aiCategoies = AiToolCategory::create($request->all());
        return response()->json([
            'message' => 'AI Tool Category created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

        $aiCategoies = AiToolCategory::findOrFail($id);
        return response()->json($aiCategoies);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $aiCategoies = AiToolCategory::findOrFail($id);
        $request->validate([
            'name' => 'sometimes|string|min:3|max:255',
        ]);

        $aiCategoies->update($request->all());
        return response()->json([
            'message' => 'AI Tool Category updated successfully',
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $aiCategoies = AiToolCategory::findOrFail($id);
        $aiCategoies->delete();
        return response()->json([
            'message' => 'AI Tool Category deleted successfully',
        ], 200);
    }
}
