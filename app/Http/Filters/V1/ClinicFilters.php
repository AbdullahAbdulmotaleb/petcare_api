<?php

namespace App\Http\Filters\V1;

class ClinicFilters extends QueryFilter
{
    protected array $allowedFilters = [
        'user_id',        // vet who owns the clinic
        'city',
        'name',
        'moderation_status',
    ];

    public function user_id($value): void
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