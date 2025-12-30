<?php

namespace App\Http\Filters\V1;

class ShelterFilter extends QueryFilter
{
    protected array $allowedFilters = [
        'user_id',
        'city',
        'moderation_status',
        'name',
    ];

    public function user_id(string $value): void
    {
        $this->builder->where('user_id', $value);
    }

    public function city(string $value): void
    {
        $this->builder->where('city', 'ILIKE', "%{$value}%");
    }

    public function name(string $value): void
    {
        $this->builder->where('name', 'ILIKE', "%{$value}%");
    }

    public function moderation_status(string $value): void
    {
        $this->builder->where('moderation_status', $value);
    }
}