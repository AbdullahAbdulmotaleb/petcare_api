<?php

namespace App\Http\Filters\V1;

class ReportFilter extends QueryFilter
{
    protected array $allowedFilters = [
        'moderation_status',
        'user_id',
        'type',
        'city',
        'species',
        'breed',
        'sex',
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
        $this->builder->where('type', 'ILIKE', "%{$value}%");
    }

    public function city(string $value): void
    {
        $this->builder->where('city', 'ILIKE', "%{$value}%");
    }

    public function species(string $value): void
    {
        $this->builder->where('species', 'ILIKE', "%{$value}%");
    }

    public function breed(string $value): void
    {
        $this->builder->where('breed', 'ILIKE', "%{$value}%");
    }

    public function sex(string $value): void
    {
        $this->builder->where('sex', $value);
    }

}