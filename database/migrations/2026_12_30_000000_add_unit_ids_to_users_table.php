<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'unit_ids')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('unit_ids')->nullable()->after('unit_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'unit_ids')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('unit_ids');
            });
        }
    }
};
