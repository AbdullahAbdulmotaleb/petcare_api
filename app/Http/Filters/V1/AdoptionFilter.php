<?php

namespace App\Http\Filters\V1;

class AdoptionFilter extends QueryFilter
{
    /**
     * Query params this filter will handle.
     *
     * Examples:
     *  - ?moderation_status=approved
     *  - ?user_id=5
     *  - ?pet_id=10
     *  - ?title=cat
     *  - ?sort=latest   (or newest)
     *  - ?sort=oldest
     */
    protected array $allowedFilters = [
        'moderation_status',
        'user_id',
        'pet_id',
        'title',
        'sort',
        'species',
        'breed',
        'sex',
        'age',
        'city',
    ];

    /**
     * Optionally used by your base class if you support generic sorting.
     */
    protected array $sortable = ['created_at'];

    protected array $searchable = ['title'];


    public function moderation_status(string $value): void
    {
        $this->builder->where('moderation_status', $value);
    }

    public function user_id(int $value): void
    {
        $this->builder->where('user_id', $value);
    }

    public function pet_id(int $value): void
    {
        $this->builder->where('pet_id', $value);
    }

    /**
     * Simple title "contains" search: ?title=cat
     */

    public function title($value)
    {
        $this->builder->where('title', 'ILIKE', "%{$value}%");
    }

    /**
     * Sort by created_at:
     *  - ?sort=latest  => ORDER BY created_at DESC
     *  - ?sort=older                => ORDER BY created_at ASC
     */

    public function sort(string $value)
    {
        $value = strtolower($value);

        if ($value === 'latest') {
            $this->builder->orderBy('created_at', 'desc');
        } elseif ($value === 'older') {
            $this->builder->orderBy('created_at', 'asc');
        }
    }

    public function species(string $value): void
    {
        $this->builder->whereHas('pet', function ($query) use ($value) {
            $query->where('species', 'ILIKE', "%{$value}%");
        });
    }

    public function breed(string $value): void
    {
        $this->builder->whereHas('pet', function ($query) use ($value) {
            $query->where('breed', 'ILIKE', "%{$value}%");
        });
    }

    public function sex(string $value): void
    {
        $this->builder->whereHas('pet', function ($query) use ($value) {
            $query->where('sex', $value);
        });
    }

    public function age(string $value): void
    {
        $this->builder->whereHas('pet', function ($query) use ($value) {
            $query->where('age', $value);
        });
    }

    public function city(string $value): void
    {
        $this->builder->whereHas('user', function ($query) use ($value) {
            $query->where('city', 'ILIKE', "%{$value}%");
        });
    }
}