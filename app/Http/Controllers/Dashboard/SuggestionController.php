<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Suggestion;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:view suggestions')->only('index');
        $this->middleware('permission:edit suggestion')->only('update');
        $this->middleware('permission:delete suggestion')->only('destroy');
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $Suggestion = Suggestion::filter($request->all())->latest()
            ->paginate(10);
        return response()->json($Suggestion);
    }
    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $Suggestion = Suggestion::findOrFail($id);
        return response()->json($Suggestion);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $Suggestion = Suggestion::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:pending,accepted,rejected',
        ]);

        $Suggestion->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Suggestion status updated successfully',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $Suggestion = Suggestion::findOrFail($id);
        $Suggestion->delete();
        return response()->json([
            'message' => 'Suggestion deleted successfully',
        ]);
    }
}
