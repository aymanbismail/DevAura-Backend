<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
        'job',
    ];

    protected $hidden = [
        'deleted_at',
        'updated_at',
        'image'
    ];

    protected $appends = [
        'image_url'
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
    }
}
