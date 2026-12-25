<?php

namespace App\Support;

use App\Models\Asset;
use Illuminate\Support\Str;

class InventoryCode
{
    /**
     * Generate a unique inventory code using configured format.
     */
    public static function generate(): string
    {
        $prefix = (string) config('sarpras.inventory_code.prefix', 'INV');
        $separator = (string) config('sarpras.inventory_code.separator', '-');
        $year = now()->format('Y');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $sequence = self::nextSequence($prefix, $separator, $year);
            $code = collect([$prefix, $year, str_pad((string) $sequence, 4, '0', STR_PAD_LEFT)])
                ->filter(fn (string $part) => $part !== '')
                ->implode($separator);

            if (! Asset::withTrashed()->where('inventory_code', $code)->exists()) {
                return $code;
            }
        }

        return collect([$prefix, $year, strtoupper(Str::random(6))])
            ->filter(fn (string $part) => $part !== '')
            ->implode($separator);
    }

    /**
     * Determine next sequence number for the current year/prefix.
     */
    private static function nextSequence(string $prefix, string $separator, string $year): int
    {
        $like = collect([$prefix, $year, ''])
            ->filter(fn (string $part) => $part !== '')
            ->implode($separator).'%';

        $max = Asset::withTrashed()
            ->where('inventory_code', 'like', $like)
            ->pluck('inventory_code')
            ->map(fn (string $code): int => (int) ltrim((string) Str::of($code)->afterLast($separator), '0'))
            ->max();

        return ((int) $max) + 1;
    }
}
