<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackView extends Model
{
    use HasFactory;

    protected $fillable = [
        'learning_track_id',
        'session_id',
        'ip_address',
        'user_agent',
        'viewed_at'
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public $timestamps = false;

    /**
     * Relationship with LearningTrack
     */
    public function learningTrack()
    {
        return $this->belongsTo(LearningTrack::class);
    }
}
