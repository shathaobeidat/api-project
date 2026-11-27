<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

abstract class Controller
{
    protected function perPage(Request $request, int $default = 15): int
    {
        return max(5, min(100, (int) $request->query('per_page', $default)));
    }

    protected function applyDateRange(
        Builder $query,
        Request $request,
        string $column
    ): Builder {
        if ($request->filled('date_from')) {
            $query->where(
                $column,
                '>=',
                Carbon::parse($request->query('date_from'))->startOfDay()
            );
        }

        if ($request->filled('date_to')) {
            $query->where(
                $column,
                '<=',
                Carbon::parse($request->query('date_to'))->endOfDay()
            );
        }

        return $query;
    }

    protected function dateRangeRules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
        ];
    }

    protected function likeTerm(string $value): string
    {
        return '%'.addcslashes(trim($value), '%_\\').'%';
    }
}