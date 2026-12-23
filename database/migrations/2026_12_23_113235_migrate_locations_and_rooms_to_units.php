<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('assets', 'unit_id')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->foreignId('unit_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            });
        }

        if (Schema::hasTable('procurement_items') && ! Schema::hasColumn('procurement_items', 'unit_id')) {
            Schema::table('procurement_items', function (Blueprint $table) {
                $table->foreignId('unit_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            });
        }

        $locationToUnit = [];

        if (Schema::hasTable('locations')) {
            foreach (DB::table('locations')->orderBy('id')->get() as $location) {
                $existingId = DB::table('units')->where('name', $location->name)->value('id');
                $unitId = $existingId ?: DB::table('units')->insertGetId([
                    'name' => $location->name,
                    'description' => $location->description,
                    'is_active' => (bool) $location->is_active,
                    'created_at' => $location->created_at,
                    'updated_at' => $location->updated_at,
                ]);

                $locationToUnit[$location->id] = $unitId;
            }

            foreach ($locationToUnit as $locationId => $unitId) {
                if (Schema::hasColumn('assets', 'location_id')) {
                    DB::table('assets')->where('location_id', $locationId)->whereNull('unit_id')->update(['unit_id' => $unitId]);
                }

                if (Schema::hasTable('procurement_items') && Schema::hasColumn('procurement_items', 'location_id')) {
                    DB::table('procurement_items')->where('location_id', $locationId)->whereNull('unit_id')->update(['unit_id' => $unitId]);
                }
            }
        }

        if (Schema::hasTable('rooms') && Schema::hasColumn('loan_items', 'room_id')) {
            foreach (DB::table('rooms')->orderBy('id')->get() as $room) {
                $unitId = $room->location_id ? ($locationToUnit[$room->location_id] ?? null) : null;
                $assetId = DB::table('loan_items')->where('room_id', $room->id)->whereNotNull('asset_id')->value('asset_id');

                if (! $assetId) {
                    $assetId = DB::table('assets')->insertGetId([
                        'inventory_code' => null,
                        'name' => $room->name,
                        'category_id' => null,
                        'unit_id' => $unitId,
                        'brand' => null,
                        'model' => null,
                        'serial_number' => null,
                        'acquisition_year' => null,
                        'acquisition_date' => null,
                        'acquisition_cost' => null,
                        'condition' => 'baik',
                        'status' => $room->is_active ? 'aktif' : 'nonaktif',
                        'notes' => $room->description,
                        'created_at' => $room->created_at,
                        'updated_at' => $room->updated_at,
                    ]);
                }

                DB::table('loan_items')->where('room_id', $room->id)->update([
                    'asset_id' => $assetId,
                    'room_id' => null,
                ]);
            }
        }

        if (Schema::hasColumn('loan_items', 'room_id')) {
            Schema::table('loan_items', function (Blueprint $table) {
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    $table->dropIndex(['room_id', 'loan_request_id']);
                    $table->dropConstrainedForeignId('room_id');
                } else {
                    $table->dropForeign(['room_id']);
                    $table->dropIndex(['room_id', 'loan_request_id']);
                    $table->dropColumn('room_id');
                }
            });
        }

        Schema::dropIfExists('rooms');

        if (Schema::hasTable('procurement_items') && Schema::hasColumn('procurement_items', 'location_id')) {
            Schema::table('procurement_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('location_id');
            });
        }

        if (Schema::hasColumn('assets', 'location_id')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('location_id');
            });
        }

        Schema::dropIfExists('locations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
        });

        if (Schema::hasTable('procurement_items')) {
            Schema::table('procurement_items', function (Blueprint $table) {
                $table->foreignId('location_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            });
        }

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('loan_items', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('asset_id')->constrained()->cascadeOnDelete();
        });

        if (Schema::hasTable('procurement_items') && Schema::hasColumn('procurement_items', 'unit_id')) {
            Schema::table('procurement_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('unit_id');
            });
        }

        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
        });
    }
};
