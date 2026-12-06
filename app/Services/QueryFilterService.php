<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class QueryFilterService
{
    /**
     * Apply safe whitelisted sorting to an Eloquent query from request parameters.
     */
    public static function applySort(Builder $query, Request $request, array $allowedColumns, string $defaultColumn = 'id', string $defaultDir = 'desc'): Builder
    {
        $sort = (string) $request->query('sort', $defaultColumn);
        $dir = strtolower((string) $request->query('dir', $defaultDir));

        if (! in_array($sort, $allowedColumns, true)) {
            $sort = $defaultColumn;
        }
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $defaultDir;
        }

        return $query->orderBy($sort, $dir);
    }
}
