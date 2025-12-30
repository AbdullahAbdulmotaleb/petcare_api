<?php

namespace App\Http\Filters\V1;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class QueryFilter
{
    protected Builder $builder;
    protected Request $request;

    /**
     * List of allowed filter keys (query params) for this filter.
     * Child classes should override this.
     *
     * @var string[]
     */
    protected array $allowedFilters = [];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Apply the filters to the given query builder.
     */
    public function apply(Builder $builder): Builder
    {
        $this->builder = $builder;

        return $this->filter($this->filters());
    }

    /**
     * Run each allowed filter method if it exists and has a non-empty value.
     */
    protected function filter(array $data): Builder
    {
        foreach ($data as $key => $value) {
            if (!method_exists($this, $key)) {
                continue;
            }

            // Skip null / empty string values
            if ($value === null || $value === '') {
                continue;
            }

            $this->{$key}($value);
        }

        return $this->builder;
    }

    /**
     * Extract only the allowed filters from the query string.
     */
    protected function filters(): array
    {
        $query = $this->request->query(); // only ?query=params, not body/files/etc.

        if (empty($this->allowedFilters)) {
            return $query;
        }

        return array_intersect_key(
            $query,
            array_flip($this->allowedFilters)
        );
    }
}