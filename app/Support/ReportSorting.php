<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class ReportSorting
{
    public const DEFAULT = 'default';

    /**
     * Apply a report-specific sort definition to a collection of row data.
     *
     * Definitions use a row key/index and an optional value type:
     * string, number, or date. Unknown sort values intentionally leave the
     * controller's default ordering untouched.
     */
    public static function rows(Collection|array $rows, ?string $sort, array $definitions): Collection
    {
        $rows = $rows instanceof Collection ? $rows : collect($rows);
        $definition = $definitions[$sort ?? self::DEFAULT] ?? null;

        if (! $definition) {
            return $rows->values();
        }

        $key = $definition['key'];
        $type = $definition['type'] ?? 'string';
        $descending = ($definition['direction'] ?? 'asc') === 'desc';

        return $rows
            ->sortBy(
                fn ($row) => self::sortValue(self::rowValue($row, $key), $type),
                SORT_NATURAL | SORT_FLAG_CASE,
                $descending
            )
            ->values();
    }

    private static function rowValue(mixed $row, string|int $key): mixed
    {
        if (is_array($row)) {
            return $row[$key] ?? null;
        }

        return data_get($row, $key);
    }

    private static function sortValue(mixed $value, string $type): mixed
    {
        if ($type === 'number') {
            return is_numeric($value) ? (float) $value : 0;
        }

        if ($type === 'date') {
            if ($value instanceof \DateTimeInterface) {
                return $value->getTimestamp();
            }

            $timestamp = is_string($value) ? strtotime($value) : false;

            return $timestamp === false ? 0 : $timestamp;
        }

        return mb_strtolower(trim((string) ($value ?? '')));
    }
}
