<?php

namespace App\Models;

use App\Http\Filters\V1\QueryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pet extends Model
{
    use HasFactory, SoftDeletes;

    // Status constants to avoid string typos
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_ADOPTED = 'adopted';

    protected $fillable = [
        'user_id',
        'name',
        'species',
        'breed',
        'sex',
        'age',
        'size',
        'color',
        'health_status',
        'vaccinated',
        'neutered',
        'good_with_kids',
        'good_with_pets',
        'description',
        'images',
        //'status',
    ];

    protected $casts = [
        'vaccinated' => 'boolean',
        'neutered' => 'boolean',
        'good_with_kids' => 'boolean',
        'good_with_pets' => 'boolean',
        'images' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function adoption()
    {
        return $this->hasOne(Adoption::class);
    }

    public function scopeFilter(Builder $builder, QueryFilter $filters)
    {
        return $filters->apply($builder);
    }
}
