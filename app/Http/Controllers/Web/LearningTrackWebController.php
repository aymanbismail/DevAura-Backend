<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LearningTrack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LearningTrackWebController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::guard('website')->user();

        // استخدام paginate بدلاً من get
        $learningTracks = LearningTrack::withCount(['views', 'likes'])
            ->filter($request->all()) // إضافة filter إذا كنت تريد البحث
            ->paginate(15); // 12 عنصر لكل صفحة

        // تحميل حالة اللايكات
        if ($user) {
            $likedTrackIds = $user->likedTracks()
                ->pluck('learning_track_id')
                ->toArray();

            $learningTracks->each(function ($track) use ($likedTrackIds) {
                $track->setAttribute('is_liked', in_array($track->id, $likedTrackIds));
            });
        } else {
            $learningTracks->each(function ($track) {
                $track->setAttribute('is_liked', false);
            });
        }

        // إرجاع البيانات مباشرة (مثل Resources)
        return response()->json($learningTracks);
    }

    public function show($slug)
    {
        $user = Auth::guard('website')->user();

        $learningTrack = LearningTrack::where('slug', $slug)
            ->withCount(['views', 'likes'])
            ->first();

        if (!$learningTrack) {
            return response()->json(['message' => 'Learning Track not found'], 404);
        }

        // تحميل حالة اللايك للمستخدم الحالي
        if ($user) {
            $isLiked = $learningTrack->likes()
                ->where('website_user_id', $user->id)
                ->exists();
            $learningTrack->setAttribute('is_liked', $isLiked);
        } else {
            $learningTrack->setAttribute('is_liked', false);
        }

        return response()->json($learningTrack);
    }

    public function incrementView(Request $request, $slug)
    {
        $learningTrack = LearningTrack::where('slug', $slug)->first();

        if (!$learningTrack) {
            return response()->json(['message' => 'Learning Track not found'], 404);
        }

        $sessionId = $request->input('session_id') ?? $request->session()->getId();
        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();

        $recorded = $learningTrack->recordView($sessionId, $ipAddress, $userAgent);

        return response()->json([
            'success' => true,
            'recorded' => $recorded,
            'views_count' => $learningTrack->views()->count(),
            'message' => $recorded ? 'View recorded successfully' : 'Already viewed in this session'
        ]);
    }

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

            $track = LearningTrack::where('slug', $slug)->firstOrFail();

            $result = $track->toggleLike($user->id);

            Log::info('Track like toggled', [
                'user_id' => $user->id,
                'track_id' => $track->id,
                'liked' => $result['liked']
            ]);

            return response()->json([
                'success' => true,
                'message' => $result['liked'] ? 'Track liked successfully' : 'Track unliked successfully',
                'data' => [
                    'liked' => $result['liked'],
                    'likes_count' => $result['likes_count']
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Toggle track like error', [
                'slug' => $slug,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle like'
            ], 500);
        }
    }

    public function getLikedUsers($slug)
    {
        try {
            $track = LearningTrack::where('slug', $slug)->firstOrFail();

            $users = $track->likedByUsers()
                ->select('website_users.id', 'website_users.name', 'website_users.avatar')
                ->latest('track_likes.created_at')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        } catch (\Exception $e) {
            Log::error('Get track liked users error', [
                'slug' => $slug,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get users'
            ], 500);
        }
    }

    public function mostLiked(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();
            $limit = $request->input('limit', 10);

            $tracks = LearningTrack::withCount(['likes', 'views'])
                ->orderBy('likes_count', 'desc')
                ->take($limit)
                ->get();

            // تحميل حالة اللايكات
            if ($user) {
                $likedTrackIds = $user->likedTracks()
                    ->pluck('learning_track_id')
                    ->toArray();

                $tracks->each(function ($track) use ($likedTrackIds) {
                    $track->setAttribute('is_liked', in_array($track->id, $likedTrackIds));
                });
            } else {
                $tracks->each(function ($track) {
                    $track->setAttribute('is_liked', false);
                });
            }

            return response()->json([
                'success' => true,
                'data' => $tracks
            ]);
        } catch (\Exception $e) {
            Log::error('Get most liked tracks error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get most liked tracks'
            ], 500);
        }
    }
}