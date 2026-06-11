<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AiTool;
use Illuminate\Http\Request;

class AiToolsController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view aiTools')->only('index');
        $this->middleware('permission:add aiTool')->only('store');
        $this->middleware('permission:edit aiTool')->only('update');
        $this->middleware('permission:delete aiTool')->only('destroy');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $aiTools = AiTool::with('category:id,name')->filter($request->all())->paginate(10);
        return response()->json($aiTools);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255',
            'image' => 'nullable|image|max:1048576|dimensions:min_width=100,min_height=100',
            'ai_tool_category_id' => 'required|exists:ai_tool_categories,id',
            'link' => 'required|url',
        ]);

        $data = $request->except('image');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $fileName);
            $data['image'] = 'uploads/' . $fileName;
        }

        $aiTool = AiTool::create($data);
        return response()->json([
            'message' => 'AI Tool created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $aiTool = AiTool::with('category:id,name')->findOrFail($id);
        return response()->json($aiTool);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $aiTool = AiTool::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|min:3|max:255',
            'image' => 'nullable|image|max:1048576|dimensions:min_width=100,min_height=100',
            'ai_tool_category_id' => 'sometimes|exists:ai_tool_categories,id',
            'link' => 'sometimes|url',
        ]);

        $oldImage = $aiTool->image;
        $data = $request->except('image');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $fileName);
            $data['image'] = 'uploads/' . $fileName;

            if ($oldImage && file_exists(public_path($oldImage))) {
                unlink(public_path($oldImage));
            }
        }
        $aiTool->update($data);
        return response()->json([
            'message' => 'AI Tool updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $aiTool = AiTool::findOrFail($id);
        if ($aiTool->image && file_exists(public_path($aiTool->image))) {
            unlink(public_path($aiTool->image));
        }
        $aiTool->delete();
        return response()->json([
            'message' => 'AI Tool deleted successfully',
        ]);
    }
}
