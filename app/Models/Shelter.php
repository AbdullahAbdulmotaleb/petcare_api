<?php

namespace App\Models;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Http\Filters\V1\QueryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shelter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'city',
        'address',
        'description',
        'google_maps_link',
        'work_hours',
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
        'image' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeFilter(Builder $builder, QueryFilter $filters)
    {
        return $filters->apply($builder);
    }

    public function scopeVisibleFor(Builder $query, ?User $user): Builder
    {
        if (!$user) {
            return $query->where('moderation_status', ModerationStatusEnum::APPROVED->value);
        }

        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere('moderation_status', ModerationStatusEnum::APPROVED->value);
        });
    }

    public function bookmarks(): MorphMany
    {
        return $this->morphMany(Bookmark::class, 'bookmarkable');
    }
}
