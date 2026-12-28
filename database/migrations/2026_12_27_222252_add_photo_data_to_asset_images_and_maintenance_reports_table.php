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
        if (DB::getDriverName() === 'sqlite') {
            if (Schema::hasTable('asset_images') && ! Schema::hasColumn('asset_images', 'data')) {
                Schema::table('asset_images', function (Blueprint $table) {
                    $table->string('path')->nullable()->change();
                    $table->binary('data')->nullable();
                    $table->string('mime', 100)->nullable();
                });
            }

            if (Schema::hasTable('maintenance_reports') && ! Schema::hasColumn('maintenance_reports', 'photo_data')) {
                Schema::table('maintenance_reports', function (Blueprint $table) {
                    $table->binary('photo_data')->nullable();
                    $table->string('photo_mime', 100)->nullable();
                });
            }

            return;
        }

        if (Schema::hasTable('asset_images') && ! Schema::hasColumn('asset_images', 'data')) {
            DB::statement('ALTER TABLE `asset_images` MODIFY COLUMN `path` VARCHAR(255) NULL AFTER `asset_id`, ADD COLUMN `data` LONGBLOB NULL AFTER `path`, ADD COLUMN `mime` VARCHAR(100) NULL AFTER `data`');
        }

        if (Schema::hasTable('maintenance_reports') && ! Schema::hasColumn('maintenance_reports', 'photo_data')) {
            DB::statement('ALTER TABLE `maintenance_reports` ADD COLUMN `photo_data` LONGBLOB NULL AFTER `photo_path`, ADD COLUMN `photo_mime` VARCHAR(100) NULL AFTER `photo_data`');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            if (Schema::hasColumn('asset_images', 'data')) {
                Schema::table('asset_images', function (Blueprint $table) {
                    $table->dropColumn(['data', 'mime']);
                });
            }

            if (Schema::hasColumn('maintenance_reports', 'photo_data')) {
                Schema::table('maintenance_reports', function (Blueprint $table) {
                    $table->dropColumn(['photo_data', 'photo_mime']);
                });
            }

            return;
        }

        if (Schema::hasColumn('asset_images', 'data')) {
            DB::statement('ALTER TABLE `asset_images` DROP COLUMN `data`, DROP COLUMN `mime`');
        }

        if (Schema::hasColumn('maintenance_reports', 'photo_data')) {
            DB::statement('ALTER TABLE `maintenance_reports` DROP COLUMN `photo_data`, DROP COLUMN `photo_mime`');
        }
    }
};
