<?php

namespace App\Models;

use App\Enums\RolesEnum;
use App\Http\Filters\V1\QueryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Clinic extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable =
        [
            'user_id',
            'name',
            'description',
            'years_of_experience',
            'phone',
            'city',
            'address',
            'google_maps_link',
            'work_hours',
            'services',
            'image',
            'moderation_status',
            'moderator_id',
            'moderation_reason',
            'moderation_date',
            'escalated_at',
            'escalated_to',
        ];

    protected $casts = [
        'moderation_date' => 'datetime',
        'escalated_at' => 'datetime',
        'work_hours' => 'array',
        'services' => 'array',
        'image' => 'array',
    ];


    public function user(): BelongsTo
    {
        // owner of the clinic – this must be a vet by business rules
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeFilter(Builder $builder, QueryFilter $filters)
    {
        return $filters->apply($builder);
    }

    public function bookmarks(): MorphMany
    {
        return $this->morphMany(Bookmark::class, 'bookmarkable');
    }
}
