<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;

class Resource extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'image',
        'resources_data',
    ];

    protected $casts = [
        'resources_data' => 'array',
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

    public function scopeFilter(Builder $builder, $filters)
    {
        // فلترة حسب الاسم
        $builder->when($filters['name'] ?? false, function (Builder $builder, $value) {
            $builder->where('name', 'like', "%$value%");
        });

        $builder->when($filters['category_id'] ?? false, function (Builder $builder, $value) {
            $builder->where('category_id', $value);
        });
    }

    // توليد slug تلقائيًا عند الإنشاء أو التحديث
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($resource) {
            $resource->slug = Str::slug($resource->name);
        });

        static::updating(function ($resource) {
            $resource->slug = Str::slug($resource->name);
        });
    }

    public function category()
    {
        return $this->belongsTo(ResourceCategory::class, 'category_id');
    }

    public function getViewsCountAttribute()
    {
        return $this->views()->count();
    }

    // Add this relationship method:
    public function views()
    {
        return $this->hasMany(ResourceView::class);
    }

    public function wasViewedInSession($sessionId)
    {
        return $this->views()
            ->where('session_id', $sessionId)
            ->exists();
    }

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


    /**
     * Likes Relationship
     */
    public function likes()
    {
        return $this->hasMany(ResourceLike::class);
    }

    /**
     * Users who liked this resource
     */
    public function likedByUsers()
    {
        return $this->belongsToMany(WebsiteUser::class, 'resource_likes', 'resource_id', 'website_user_id')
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
     * Check if current user liked this resource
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
}
