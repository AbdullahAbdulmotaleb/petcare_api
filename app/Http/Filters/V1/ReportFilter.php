<?php

namespace App\Http\Filters\V1;

class ReportFilter extends QueryFilter
{
    protected array $allowedFilters = [
        'moderation_status',
        'user_id',
        'type',
        'city',
        'species'
    ];

    public function moderation_status(string $value): void
    {
        $this->builder->where('moderation_status', $value);
    }

    public function user_id(string $value): void
    {
        $this->builder->where('user_id', $value);
    }

    public function type(string $value): void
    {
        $this->builder->where('type', 'LIKE', "%{$value}%");
    }

    public function city(string $value): void
    {
        $this->builder->where('city', 'LIKE', "%{$value}%");
    }

    public function species(string $value): void
    {
        $this->builder->where('species', 'LIKE', "%{$value}%");
    }

}