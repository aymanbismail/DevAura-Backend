<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AiTool;
use App\Models\LearningTrack;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\Suggestion;
use App\Models\Team;
use App\Models\WebsiteUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SummaryController extends Controller
{
    public function summary()
    {
        // Cards data
        $totalResources = Resource::count();
        $totalAiTools = AiTool::count();
        $totalLearningTracks = LearningTrack::count();
        $totalWebsiteUsers = WebsiteUser::count();
        $clinicSuggestions = Suggestion::count();
        $totalTeamMembers = Team::count();

        // Bar chart data - Resources count by category
        $resourcesBreakdown = ResourceCategory::withCount('resources')
            ->get()
            ->map(function ($category) {
                return [
                    'name' => $category->name,
                    'count' => $category->resources_count
                ];
            })
            ->toArray();

        // Pie chart data - Suggestions status
        $pendingSuggestions = Suggestion::where('status', 'pending')->count();
        $acceptedSuggestions = Suggestion::where('status', 'accepted')->count();
        $rejectedSuggestions = Suggestion::where('status', 'rejected')->count();

        // Line chart data - Daily website users registration
        $usersData = WebsiteUser::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count')
        )
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'count' => $item->count
                ];
            })
            ->toArray();

        return response()->json([
            // Cards counts
            'resources_count' => $totalResources,
            'ai_tools_count' => $totalAiTools,
            'learning_tracks_count' => $totalLearningTracks,
            'website_users_count' => $totalWebsiteUsers,
            'suggestions_count' => $clinicSuggestions,
            'team_members_count' => $totalTeamMembers,

            // Bar chart data - Resources by category
            'resources_breakdown' => $resourcesBreakdown,

            // Pie chart data - Suggestions status
            'suggestions_status' => [
                ['name' => 'Pending', 'value' => $pendingSuggestions],
                ['name' => 'Accepted', 'value' => $acceptedSuggestions],
                ['name' => 'Rejected', 'value' => $rejectedSuggestions]
            ],

            // Line chart data - Daily user registrations
            'daily_users_registration' => $usersData
        ]);
    }
}