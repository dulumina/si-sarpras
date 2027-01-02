<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Observers\AssetObserver;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'inventory_code',
    'name',
    'category_id',
    'location_id',
    'brand',
    'model',
    'serial_number',
    'acquisition_year',
    'acquisition_date',
    'acquisition_cost',
    'condition',
    'status',
    'notes',
])]
#[ObservedBy(AssetObserver::class)]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the category of the asset.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the location of the asset.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Get the images of the asset.
     *
     * @return HasMany<AssetImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(AssetImage::class);
    }

    /**
     * Get the change history of the asset.
     *
     * @return HasMany<AssetHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(AssetHistory::class)->latest('id');
    }

    /**
     * Get the damage reports filed for this asset.
     *
     * @return HasMany<MaintenanceReport, $this>
     */
    public function maintenanceReports(): HasMany
    {
        return $this->hasMany(MaintenanceReport::class)->latest('id');
    }

    /**
     * Get the maintenance schedules defined for this asset.
     *
     * @return HasMany<MaintenanceSchedule, $this>
     */
    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class)->orderBy('next_due_at');
    }

    /**
     * Grouped asset aggregates per location and identity (same name/brand/model/category).
     * Excludes disposed assets (status dihapus) from display/counts.
     *
     * @return Collection<int, object{
     *     location_id: int|null,
     *     category_id: int|null,
     *     name: string,
     *     brand: string|null,
     *     model: string|null,
     *     jumlah: int,
     *     total_nilai_perolehan: string,
     *     jumlah_aktif: int,
     *     jumlah_dipinjam: int,
     *     jumlah_dalam_perbaikan: int
     * }>
     */
    public static function identityGroups(): Collection
    {
        return self::query()
            ->where('status', '!=', AssetStatus::Dihapus->value)
            ->selectRaw('location_id, category_id, name, brand, model')
            ->selectRaw('count(*) as jumlah')
            ->selectRaw('coalesce(sum(acquisition_cost), 0) as total_nilai_perolehan')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as jumlah_aktif', [AssetStatus::Aktif->value])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as jumlah_dipinjam', [AssetStatus::Dipinjam->value])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as jumlah_dalam_perbaikan', [AssetStatus::DalamPerbaikan->value])
            ->groupBy('location_id', 'category_id', 'name', 'brand', 'model')
            ->orderBy('name')
            ->get();
    }

    /**
     * Template suggestions for the asset form, grouped across all locations.
     *
     * @return Collection<int, array{name: string, brand: string|null, model: string|null, category_id: int|null, condition: string, status: string, acquisition_year: int|null, acquisition_cost: string|null}>
     */
    public static function suggestions(string $search = '', int $limit = 10): Collection
    {
        $query = self::query()->select([
            'name',
            'brand',
            'model',
            'category_id',
            'condition',
            'status',
            'acquisition_year',
            'acquisition_cost',
        ]);

        if ($search !== '') {
            $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('name', $like, '%'.$search.'%');
        }

        return $query
            ->latest('id')
            ->limit(max($limit * 5, 50))
            ->get()
            ->unique(fn (self $asset): string => implode('|', [
                $asset->name,
                $asset->brand ?? '',
                $asset->model ?? '',
                $asset->category_id ?? '',
            ]))
            ->take($limit)
            ->map(fn (self $asset): array => [
                'name' => $asset->name,
                'brand' => $asset->brand,
                'model' => $asset->model,
                'category_id' => $asset->category_id,
                'condition' => $asset->condition->value,
                'status' => $asset->status->value,
                'acquisition_year' => $asset->acquisition_year,
                'acquisition_cost' => $asset->acquisition_cost !== null ? (string) $asset->acquisition_cost : null,
            ])
            ->values();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition' => AssetCondition::class,
            'status' => AssetStatus::class,
            'acquisition_year' => 'integer',
            'acquisition_date' => 'date',
            'acquisition_cost' => 'decimal:2',
        ];
    }
}
