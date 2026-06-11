<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Notifiable;
class WebsiteUser extends Authenticatable implements JWTSubject
{
    use HasFactory , Notifiable;

    protected $table = 'website_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'google_id',
        'provider',
        'phone',
        'status',
        'email_verified_at',
        'last_login_at',
    ];

    protected $hidden = [
        'avatar',
        'password',
        'remember_token',
    ];

    protected $appends = [
        'avatar_url'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function scopeFilter(Builder $builder, $filters)
    {
        // فلترة حسب الاسم
        $builder->when($filters['name'] ?? false, function (Builder $builder, $value) {
            $builder->where('name', 'like', "%$value%");
        });

        $builder->when($filters['provider'] ?? false, function (Builder $builder, $value) {
            $builder->where('provider', $value);
        });
        $builder->when($filters['status'] ?? false, function (Builder $builder, $value) {
            $builder->where('status', $value);
        });
    }



    // JWT Methods
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'type' => 'website_user',
            'email' => $this->email,
            'name' => $this->name,
        ];
    }

    // Accessors
    public function getAvatarUrlAttribute()
    {
        if ($this->avatar) {
            // إذا كانت الصورة من Google
            if (filter_var($this->avatar, FILTER_VALIDATE_URL)) {
                return $this->avatar;
            }
            // إذا كانت صورة محلية
            if (file_exists(public_path($this->avatar))) {
                return url($this->avatar);
            }
        }
        return url('images/th.jpeg');
    }

    // Helper Methods
    public function isActive()
    {
        return $this->status === 'active';
    }

    public function updateLastLogin()
    {
        $this->update(['last_login_at' => now()]);
    }

    /**
     * Resources Likes Relationship
     */
    public function likedResources()
    {
        return $this->belongsToMany(Resource::class, 'resource_likes', 'website_user_id', 'resource_id')
            ->withTimestamps();
    }

    /**
     * Tracks Likes Relationship
     */
    public function likedTracks()
    {
        return $this->belongsToMany(LearningTrack::class, 'track_likes', 'website_user_id', 'learning_track_id')
            ->withTimestamps();
    }

    /**
     * Resource Likes
     */
    public function resourceLikes()
    {
        return $this->hasMany(ResourceLike::class, 'website_user_id');
    }

    /**
     * Track Likes
     */
    public function trackLikes()
    {
        return $this->hasMany(TrackLike::class, 'website_user_id');
    }
}
