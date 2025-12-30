<?php

namespace App\Http\Filters\V1;

class UserFilters extends QueryFilter
{
    /**
     * Allowed query params: ?name=, ?email=, ?role=, ?search=, ?trashed=
     */
    protected array $allowedFilters = [
        'name',
        'email',
        'role',
        'search',
        'trashed',
    ];

    /**
     * Filter to include/only show soft-deleted users
     * ?trashed=only - only show deleted users
     * ?trashed=with - include deleted users with active ones
     */
    public function trashed(string $value): void
    {
        if ($value === 'only') {
            $this->builder->onlyTrashed();
        } elseif ($value === 'with') {
            $this->builder->withTrashed();
        }
    }

    /**
     * Search both name and email (case-insensitive)
     */
    public function search(string $value): void
    {
        $searchTerm = '%' . strtolower($value) . '%';
        $this->builder->where(function ($query) use ($searchTerm) {
            $query->whereRaw('LOWER(name) LIKE ?', [$searchTerm])
                  ->orWhereRaw('LOWER(email) LIKE ?', [$searchTerm]);
        });
    }

    public function name(string $value): void
    {
        // Case-insensitive partial match on name
        $this->builder->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($value) . '%']);
    }

    public function email(string $value): void
    {
        // Case-insensitive partial match on email
        $this->builder->whereRaw('LOWER(email) LIKE ?', ['%' . strtolower($value) . '%']);
    }

    public function role(string $value): void
    {
        $this->builder->where('role', $value);
    }

    
}