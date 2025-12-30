<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Http\Filters\V1\QueryFilter;
use App\Notifications\EmailVerificationNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'city',
        'address',
        'avatar',
        'two_factor_code',
        'two_factor_expires_at',
        'two_factor_enabled',
        'two_factor_backup_codes',
        'role',
        'is_locked',
        'login_attempts',
        'last_login_at',
        'last_login_ip',
        'deletion_grace_period_ends_at',
        'two_factor_recovery_codes',
        'two_factor_recovery_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        //'password' => 'hashed',
        'last_login_at' => 'datetime',
        'is_locked' => 'boolean',
        //'last_login_ip' => 'string',
        'two_factor_enabled' => 'boolean',
        'two_factor_backup_codes' => 'array',
        'two_factor_expires_at' => 'datetime',
        'deletion_grace_period_ends_at' => 'datetime',
        'deleted_at' => 'datetime',
        'email_verified_at' => 'datetime',
    ];

    public function shelter(): HasOne
    {
        return $this->hasOne(Shelter::class);
    }

    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class);
    }
    public function clinic(): HasOne
    {
        return $this->hasOne(Clinic::class);

    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);

    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);

    }

    public function scopeFilter(Builder $builder, QueryFilter $filters): mixed
    {
        return $filters->apply($builder);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /* protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    } */

    /**
     * Check if user is within deletion grace period
     */
    public function isWithinDeletionGracePeriod(): bool
    {
        if (!$this->deleted_at || !$this->deletion_grace_period_ends_at) {
            return false;
        }

        return now()->lt($this->deletion_grace_period_ends_at);
    }

    /**
     * Check if user should be permanently deleted (grace period expired)
     */
    public function shouldBePermanentlyDeleted(): bool
    {
        if (!$this->deleted_at || !$this->deletion_grace_period_ends_at) {
            return false;
        }

        return now()->gt($this->deletion_grace_period_ends_at);
    }
    // Add to User model
    public function sendEmailVerificationNotification()
    {
        $this->notify(new EmailVerificationNotification());
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withTimestamps();
    }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = is_null($value) ? null : strtolower(trim((string) $value));
    }

    public function setNameAttribute($value)
    {
        $this->attributes['name'] = is_null($value) ? null : strtolower(trim((string) $value));
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function hasBookmarked($model): bool
    {
        return $this->bookmarks()
            ->where('bookmarkable_type', $model::class)
            ->where('bookmarkable_id', $model->getKey())
            ->exists();
    }

    public function bookmark($model): Bookmark
    {
        return $this->bookmarks()->firstOrCreate([
            'bookmarkable_type' => $model::class,
            'bookmarkable_id' => $model->getKey(),
        ]);
    }

    public function unbookmark($model): bool
    {
        return (bool) $this->bookmarks()
            ->where('bookmarkable_type', $model::class)
            ->where('bookmarkable_id', $model->getKey())
            ->delete();
    }

}
