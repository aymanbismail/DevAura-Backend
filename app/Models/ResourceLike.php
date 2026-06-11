<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResourceLike extends Model
{
    use HasFactory;

    protected $fillable = [
        'website_user_id',
        'resource_id',
    ];

    protected $hidden = [
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(WebsiteUser::class, 'website_user_id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class);
    }
}
