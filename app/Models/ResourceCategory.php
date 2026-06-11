<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ResourceCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function resources()
    {
        return $this->hasMany(Resource::class, 'category_id');
    }

    public function scopeFilter(Builder $builder, $filters)
    {
        // فلترة حسب الاسم
        $builder->when($filters['name'] ?? false, function (Builder $builder, $value) {
            $builder->where('name', 'like', "%$value%");
        });
    }
}
