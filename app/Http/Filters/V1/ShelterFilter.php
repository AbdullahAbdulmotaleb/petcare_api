<?php

namespace App\Http\Filters\V1;

class ShelterFilter extends QueryFilter
{
    protected array $allowedFilters = [
        'user_id',
        'city',
        'moderation_status',
    ];

    public function user_id(string $value): void
    {
        $this->builder->where('user_id', $value);
    }

    public function city(string $value): void
    {
        $this->builder->where('city', 'like', "%{$value}%");
    }

    public function moderation_status(string $value): void
    {
        $this->builder->where('moderation_status', $value);
    }
}