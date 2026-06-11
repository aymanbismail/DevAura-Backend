<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\LearningTrack;
use Illuminate\Http\Request;

class LearningTrackController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view learningTracks')->only('index');
        $this->middleware('permission:add learningTrack')->only('store');
        $this->middleware('permission:edit learningTrack')->only('update');
        $this->middleware('permission:delete learningTrack')->only('destroy');
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $LearningTracks = LearningTrack::withCount('views')
            ->filter($request->all())->paginate(10);
        return response()->json($LearningTracks);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:255|unique:learning_tracks,name',
            'image' => 'nullable|image|max:1048576|dimensions:min_width=100,min_height=100',
            'description' => 'required|string|max:2000',
            'topics' => 'array',
            'topics.*.name' => 'required_with:topics|string|min:3|max:255',
            'topics.*.description' => 'required_with:topics|string|max:1000',
        ]);

        $data = $request->except('image');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $fileName);
            $data['image'] = 'uploads/' . $fileName;
        }

        $LearningTrack = LearningTrack::create($data);

        return response()->json([
            'message' => 'Learning Track created successfully',
        ], 201);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $LearningTrack = LearningTrack::withCount('views')->findOrFail($id);
        return response()->json($LearningTrack);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $LearningTrack = LearningTrack::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|min:3|max:255|unique:learning_tracks,name,' . $LearningTrack->id,
            'image' => 'nullable|image|max:1048576|dimensions:min_width=100,min_height=100',
            'description' => 'sometimes|string|max:2000',
            'topics' => 'array',
            'topics.*.name' => 'required_with:topics|string|min:3|max:255',
            'topics.*.description' => 'required_with:topics|string|max:1000',
        ]);

        $oldImage = $LearningTrack->image;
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

        $LearningTrack->update($data);

        return response()->json([
            'message' => 'Learning Track updated successfully',
        ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $LearningTrack = LearningTrack::findOrFail($id);
        if ($LearningTrack->image && file_exists(public_path($LearningTrack->image))) {
            unlink(public_path($LearningTrack->image));
        }
        $LearningTrack->delete();
        return response()->json([
            'message' => 'Learning Track deleted successfully',
        ]);
    }
}
