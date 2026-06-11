<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackLike extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_user_id',
        'learning_track_id',
    ];

    protected $hidden = [
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(WebsiteUser::class, 'website_user_id');
    }

    public function track()
    {
        return $this->belongsTo(LearningTrack::class, 'learning_track_id');
    }
}
