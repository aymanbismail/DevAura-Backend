<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use Illuminate\Http\Request;

class ResourceController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view resources')->only('index');
        $this->middleware('permission:add resource')->only('store');
        $this->middleware('permission:edit resource')->only('update');
        $this->middleware('permission:delete resource')->only('destroy');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $resources = Resource::with('category:id,name')->withCount('views')
            ->filter($request->all())->paginate(10);
        return response()->json($resources);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255|unique:resources,name',
            'image' => 'nullable|image|max:1048576|dimensions:min_width=100,min_height=100',
            'category_id' => 'required|exists:resource_categories,id',
            'resources_data' => 'array',
            'resources_data.*.name' => 'required_with:resources_data|string|min:3|max:255',
            'resources_data.*.description' => 'required_with:resources_data|string|max:1000',
            'resources_data.*.type' => 'required_with:resources_data|in:Course,Documentation,Tool',
            'resources_data.*.link' => 'required_with:resources_data|url',
        ]);

        $data = $request->except('image');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $fileName);
            $data['image'] = 'uploads/' . $fileName;
        }

        $resource = Resource::create($data);

        return response()->json([
            'message' => 'Resource created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $resource = Resource::with('category:id,name')->findOrFail($id);
        return response()->json($resource);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $resource = Resource::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|min:3|max:255|unique:resources,name,' . $resource->id,
            'image' => 'nullable|image|max:1048576|dimensions:min_width=100,min_height=100',
            'category_id' => 'sometimes|exists:resource_categories,id',
            'resources_data' => 'array',
            'resources_data.*.name' => 'required_with:resources_data|string|min:3|max:255',
            'resources_data.*.description' => 'required_with:resources_data|string|max:1000',
            'resources_data.*.type' => 'required_with:resources_data|in:Course,Documentation,Tool',
            'resources_data.*.link' => 'required_with:resources_data|url',
        ]);

        $oldImage = $resource->image;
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

        $resource->update($data);

        return response()->json([
            'message' => 'Resource updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $resource = Resource::findOrFail($id);
        if ($resource->image && file_exists(public_path($resource->image))) {
            unlink(public_path($resource->image));
        }
        $resource->delete();
        return response()->json([
            'message' => 'Resource deleted successfully',
        ]);
    }
}
