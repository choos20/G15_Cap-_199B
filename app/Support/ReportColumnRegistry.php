<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class ReportColumnRegistry
{
    public static function definition(string $reportKey): array
    {
        return config('report_columns')[$reportKey] ?? ['title' => $reportKey, 'columns' => []];
    }

    public static function columns(string $reportKey): array
    {
        return collect(self::definition($reportKey)['columns'] ?? [])
            ->sortBy('order')
            ->values()
            ->map(fn (array $column): array => array_merge([
                'exportable' => true,
                'essential' => false,
                'csvIndex' => null,
            ], $column))
            ->all();
    }

    public static function selectedIds(string $reportKey, string|array|null $raw): array
    {
        $columns = self::columns($reportKey);
        $valid = collect($columns)->pluck('id')->all();

        if ($raw === null || $raw === '') {
            return $valid;
        }

        $requested = is_array($raw) ? $raw : explode(',', $raw);
        $selected = collect($requested)
            ->map(fn ($id) => (string) $id)
            ->filter(fn (string $id) => in_array($id, $valid, true))
            ->unique()
            ->values()
            ->all();

        return $selected !== [] ? $selected : $valid;
    }

    /**
     * Filter a CSV heading/row pair while preserving the report's configured
     * order and ignoring stale or non-exportable UI-only columns.
     */
    public static function filterCsv(string $reportKey, string|array|null $raw, array $headings, iterable $rows): array
    {
        if ($raw === null || $raw === '') {
            return [$headings, collect($rows)->values()->all()];
        }

        $selected = array_flip(self::selectedIds($reportKey, $raw));
        $columns = collect(self::columns($reportKey))
            ->filter(fn (array $column) => ($column['exportable'] ?? true) && (isset($column['csvIndex']) || isset($column['csvIndexes'])))
            ->filter(fn (array $column) => isset($selected[$column['id']]))
            ->sortBy('csvIndex')
            ->values();

        if ($columns->isEmpty()) {
            return [$headings, collect($rows)->values()->all()];
        }

        $indexes = $columns->flatMap(function (array $column): array {
            if (isset($column['csvIndexes'])) {
                return array_map('intval', $column['csvIndexes']);
            }

            return [(int) $column['csvIndex']];
        })->values()->all();
        $filteredHeadings = array_map(
            fn (int $index, int $position) => $headings[$index] ?? $columns[$position]['label'],
            $indexes,
            array_keys($indexes)
        );
        $filteredRows = collect($rows)->map(function ($row) use ($indexes): array {
            $values = is_array($row) ? array_values($row) : array_values((array) $row);

            return array_map(fn (int $index) => $values[$index] ?? '', $indexes);
        })->values()->all();

        return [$filteredHeadings, $filteredRows];
    }

    public static function filterAssociativeRow(string $reportKey, string|array|null $raw, array $row): array
    {
        $selected = array_flip(self::selectedIds($reportKey, $raw));
        $columns = collect(self::columns($reportKey))
            ->filter(fn (array $column) => ($column['exportable'] ?? true) && isset($selected[$column['id']]))
            ->sortBy('order');

        return $columns->mapWithKeys(function (array $column) use ($row): array {
            $sourceKey = $column['sourceKey'] ?? $column['id'];

            return [$column['label'] => $row[$sourceKey] ?? ''];
        })->all();
    }
}
