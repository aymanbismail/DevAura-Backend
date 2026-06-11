<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Suggestion;
use Illuminate\Http\Request;

class SuggestionWebController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'suggestion' => 'required|string|min:10',
        ]);

        Suggestion::create($validated);

        return response()->json([
            'message' => 'Suggestion submitted successfully',
        ], 201);
    }
}
