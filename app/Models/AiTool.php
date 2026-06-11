<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AiTool extends Model
{
    use HasFactory;

    protected $fillable = [
        'ai_tool_category_id',
        'image',
        'name',
        'link'
    ];

    protected $hidden = [
        'deleted_at',
        'updated_at',
        'image'
    ];

    protected $appends = [
        'image_url'
    ];

    public function category()
    {
        return $this->belongsTo(AiToolCategory::class, 'ai_tool_category_id');
    }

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
            $builder->where('ai_tool_category_id', $value);
        });
    }
}
