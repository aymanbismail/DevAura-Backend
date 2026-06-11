<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use App\Models\ResourceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ResourceWebController extends Controller
{
    public function getAllResourceCategories()
    {
        $resourceCategories = ResourceCategory::all();
        return response()->json($resourceCategories);
    }


    public function index(Request $request)
    {
        $user = Auth::guard('website')->user();
        $resources = Resource::with('category:id,name')
            ->withCount(['views', 'likes'])
            ->filter($request->all())
            ->paginate(15);

        if ($user) {
            $likedResourceIds = $user->likedResources()
                ->pluck('resource_id')
                ->toArray();

            $resources->each(function ($resource) use ($likedResourceIds) {
                // إعادة تعيين القيمة بدون استدعاء accessor
                $resource->setAttribute('is_liked', in_array($resource->id, $likedResourceIds));
            });
        }

        return response()->json($resources);
    }

    public function show(string $slug)
    {
        $user = Auth::guard('website')->user();

        $resource = Resource::with('category:id,name')
            ->where('slug', $slug)
            ->withCount('views')
            ->firstOrFail();

        // تحميل حالة اللايك للمستخدم الحالي
        if ($user) {
            $isLiked = $resource->likes()
                ->where('website_user_id', $user->id)
                ->exists();
            $resource->setAttribute('is_liked', $isLiked);
        }

        return response()->json($resource);
    }

    /**
     * Increment resource view count (Session-based)
     */
    public function incrementView(Request $request, $slug)
    {
        $resource = Resource::where('slug', $slug)->first();

        if (!$resource) {
            return response()->json(['message' => 'Resource not found'], 404);
        }

        // Get session_id from frontend or create one
        $sessionId = $request->input('session_id') ?? $request->session()->getId();
        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();

        // Record the view (will automatically check for existing session)
        $recorded = $resource->recordView($sessionId, $ipAddress, $userAgent);

        return response()->json([
            'success' => true,
            'recorded' => $recorded,
            'views_count' => $resource->views()->count(),
            'message' => $recorded ? 'View recorded successfully' : 'Already viewed in this session'
        ]);
    }

    /**
     * Toggle like for resource
     */
    public function toggleLike(Request $request, $slug)
    {
        try {
            $user = Auth::guard('website')->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please login first'
                ], 401);
            }

            $resource = Resource::where('slug', $slug)->firstOrFail();

            $result = $resource->toggleLike($user->id);

            Log::info('Resource like toggled', [
                'user_id' => $user->id,
                'resource_id' => $resource->id,
                'liked' => $result['liked']
            ]);

            return response()->json([
                'success' => true,
                'message' => $result['liked'] ? 'Resource liked successfully' : 'Resource unliked successfully',
                'data' => [
                    'liked' => $result['liked'],
                    'likes_count' => $result['likes_count']
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Toggle like error', [
                'slug' => $slug,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle like'
            ], 500);
        }
    }

    /**
     * Get users who liked a resource
     */
    public function getLikedUsers($slug)
    {
        try {
            $resource = Resource::where('slug', $slug)->firstOrFail();

            $users = $resource->likedByUsers()
                ->select('website_users.id', 'website_users.name', 'website_users.avatar')
                ->latest('resource_likes.created_at')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        } catch (\Exception $e) {
            Log::error('Get liked users error', [
                'slug' => $slug,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get users'
            ], 500);
        }
    }

    /**
     * Get most liked resources
     */

    public function mostLiked(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();
            $limit = $request->input('limit', 10);

            $resources = Resource::with('category:id,name')
                ->withCount(['likes', 'views'])
                ->orderBy('likes_count', 'desc')
                ->take($limit)
                ->get();

            // تحميل حالة اللايكات
            if ($user) {
                $likedResourceIds = $user->likedResources()
                    ->pluck('resource_id')
                    ->toArray();

                $resources->each(function ($resource) use ($likedResourceIds) {
                    $resource->setAttribute('is_liked', in_array($resource->id, $likedResourceIds));
                });
            }

            return response()->json([
                'success' => true,
                'data' => $resources
            ]);
        } catch (\Exception $e) {
            Log::error('Get most liked resources error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get most liked resources'
            ], 500);
        }
    }
}
