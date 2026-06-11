<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;

class TeamController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view teams')->only('index');
        $this->middleware('permission:add team')->only('store');
        $this->middleware('permission:edit team')->only('update');
        $this->middleware('permission:delete team')->only('destroy');
    }

    public function websiteTeam()
    {
        $team = Team::all();
        return response()->json($team);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $teams = Team::filter($request->all())->paginate(10);
        return response()->json($teams);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $request->validate([
            'name' => 'required|string|min:3|max:255|unique:teams,name',
            'image' => 'required|image|max:1048576|dimensions:min_width=100,min_height=100',
            'job' => 'required|string|min:3|max:255',
        ]);

        $data = $request->except('image');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads'), $fileName);
            $data['image'] = 'uploads/' . $fileName;
        }

        $team = Team::create($data);

        return response()->json([
            'message' => 'Team member created successfully',
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $team = Team::findOrFail($id);
        return response()->json($team);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $team = Team::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|min:3|max:255|unique:teams,name,' . $team->id,
            'image' => 'sometimes|image|max:1048576|dimensions:min_width=100,min_height=100',
            'job' => 'sometimes|string|min:3|max:255',
        ]);

        $oldImage = $team->image;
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

        $team->update($data);

        return response()->json([
            'message' => 'Team member updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $team = Team::findOrFail($id);
        if ($team->image && file_exists(public_path($team->image))) {
            unlink(public_path($team->image));
        }
        $team->delete();
        return response()->json([
            'message' => 'Team member deleted successfully',
        ]);
    }
}
