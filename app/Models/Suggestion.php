<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Suggestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'subject',
        'suggestion',
        'status',
    ];

    public function scopeFilter(Builder $builder, $filters)
    {
        // فلترة حسب الاسم
        $builder->when($filters['name'] ?? false, function (Builder $builder, $value) {
            $builder->where('name', 'like', "%$value%");
        });

        $builder->when($filters['status'] ?? false, function (Builder $builder, $value) {
            $builder->where('status', $value);
        });
    }
}
