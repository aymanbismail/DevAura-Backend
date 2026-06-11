<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;

class LearningTrack extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'image', 'description', 'topics'];

    protected $casts = [
        'topics' => 'array',
    ];

    protected $hidden = [
        'deleted_at',
        'updated_at',
        'image'
    ];

    protected $appends = [
        'image_url',
        'views_count',
        'likes_count', 
        'is_liked'
    ];

    public function getImageUrlAttribute()
    {
        if ($this->image && file_exists(public_path($this->image))) {
            return url($this->image);
        }
        return url('images/default.webp');
    }

    /**
     * Get total views count
     */
    public function getViewsCountAttribute()
    {
        return $this->views()->count();
    }

    /**
     * Relationship with TrackViews
     */
    public function views()
    {
        return $this->hasMany(TrackView::class);
    }

    /**
     * Check if track was viewed in current session
     */
    public function wasViewedInSession($sessionId)
    {
        return $this->views()
            ->where('session_id', $sessionId)
            ->exists();
    }

    /**
     * Record a new view
     */
    public function recordView($sessionId, $ipAddress = null, $userAgent = null)
    {
        // تحقق إذا كان تم المشاهدة في هذه الجلسة
        if ($this->wasViewedInSession($sessionId)) {
            return false;
        }

        $this->views()->create([
            'session_id' => $sessionId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'viewed_at' => now(),
        ]);

        return true;
    }

    public function scopeFilter(Builder $builder, $filters)
    {
        // فلترة حسب الاسم
        $builder->when($filters['name'] ?? false, function (Builder $builder, $value) {
            $builder->where('name', 'like', "%$value%");
        });
    }


    /**
     * Likes Relationship
     */
    public function likes()
    {
        return $this->hasMany(TrackLike::class, 'learning_track_id');
    }

    /**
     * Users who liked this track
     */
    public function likedByUsers()
    {
        return $this->belongsToMany(WebsiteUser::class, 'track_likes', 'learning_track_id', 'website_user_id')
            ->withTimestamps();
    }

    /**
     * Get likes count
     */
    public function getLikesCountAttribute()
    {
        return $this->likes()->count();
    }

    /**
     * Check if current user liked this track
     */
    public function getIsLikedAttribute()
    {
        $user = auth('website')->user();

        if (!$user) {
            return false;
        }

        return $this->likes()
            ->where('website_user_id', $user->id)
            ->exists();
    }

    /**
     * Toggle like for a user
     */
    public function toggleLike($userId)
    {
        $existingLike = $this->likes()
            ->where('website_user_id', $userId)
            ->first();

        if ($existingLike) {
            $existingLike->delete();
            return ['liked' => false, 'likes_count' => $this->likes()->count()];
        }

        $this->likes()->create(['website_user_id' => $userId]);
        return ['liked' => true, 'likes_count' => $this->likes()->count()];
    }

    /**
     * Boot method to handle slug generation automatically.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($track) {
            $track->slug = Str::slug($track->name);
        });

        static::updating(function ($track) {
            $track->slug = Str::slug($track->name);
        });
    }
}
