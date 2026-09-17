<?php

namespace Yarm\Yarm\Services;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class DistinctRefPaginator
{
    public static function paginate($query, int $perPage, string $pageName = 'page', ?int $page = null): LengthAwarePaginator
    {
        $page = $page ?: LengthAwarePaginator::resolveCurrentPage($pageName);
        $perPage = max(1, $perPage);

        $total = (clone $query)->distinct()->count('refs.id');

        $ids = (clone $query)
            ->select('refs.id')
            ->groupBy('refs.id')
            ->forPage($page, $perPage)
            ->pluck('refs.id')
            ->all();

        $items = new EloquentCollection();

        if ($ids !== []) {
            $positions = array_flip(array_map('intval', $ids));

            $items = new EloquentCollection((clone $query)
                ->whereIn('refs.id', $ids)
                ->distinct()
                ->get()
                ->sortBy(fn ($ref) => $positions[(int) $ref->id] ?? PHP_INT_MAX)
                ->values()
                ->all());
        }

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => $pageName,
        ]);
    }
}
