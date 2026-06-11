<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResourceView extends Model
{
    use HasFactory;

    protected $fillable = [
        'resource_id',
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
     * Relationship with Resource
     */
    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }
}
