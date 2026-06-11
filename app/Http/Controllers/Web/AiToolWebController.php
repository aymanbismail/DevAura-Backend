<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AiTool;
use App\Models\AiToolCategory;
use Illuminate\Http\Request;

class AiToolWebController extends Controller
{
    public function getAllAiCategories()
    {
        $aiCategoies = AiToolCategory::all();
        return response()->json($aiCategoies);
    }

    public function index(Request $request)
    {
        $aiTools = AiTool::with('category:id,name')->filter($request->all())->paginate(15);
        return response()->json($aiTools);
    }


}
