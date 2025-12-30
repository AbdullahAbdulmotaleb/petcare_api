<?php

namespace App\Http\Filters\V1;

class PetFilter extends QueryFilter
{
    protected array $allowedFilters = [
        'species',
        'sex',
        'size',
        'vaccinated',
        'good_with_kids',
        'good_with_pets'
    ];

    public function species($value)
    {
        $this->builder->where('species', $value);
    }

    public function sex($value)
    {
        $this->builder->where('sex', 'like', "%$value%");
    }

    public function size($value)
    {
        $this->builder->where('size', 'like', "%$value%");
    }

    public function vaccinated($value)
    {
        $this->builder->where('vaccinated', 'like', "%$value%");
    }

    public function goodWithKids($value)
    {
        $this->builder->where('good_with_kids', 'like', "%$value%");
    }
    public function goodWithPets($value)
    {
        $this->builder->where('good_with_pets', 'like', "%$value%");
    }
}
