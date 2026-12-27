<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['module', 'unit_scope', 'name', 'steps', 'is_active'])]
class ApprovalFlow extends Model
{
    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Resolve the active approval steps for a module based on the units involved.
     *
     * @param  list<int>  $unitIds
     * @return list<array{role: string, title: string}>
     */
    public static function stepsFor(string $module, array $unitIds): array
    {
        $scope = filled($unitIds) && Unit::query()
            ->whereIn('id', $unitIds)
            ->where('is_university_unit', true)
            ->exists() ? 'university' : 'regular';

        return static::query()
            ->where('module', $module)
            ->where('unit_scope', $scope)
            ->where('is_active', true)
            ->value('steps') ?? [];
    }

    /**
     * The approval step at the given index, if any.
     *
     * @return array{role: string, title: string}|null
     */
    public function stepAt(int $index): ?array
    {
        return $this->steps[$index] ?? null;
    }
}
