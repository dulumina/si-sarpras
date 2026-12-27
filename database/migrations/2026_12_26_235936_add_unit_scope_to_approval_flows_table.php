<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->string('unit_scope', 20)->default('regular')->after('module');
            $table->dropUnique(['module']);
            $table->unique(['module', 'unit_scope'], 'approval_flows_module_scope_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('approval_flows', function (Blueprint $table) {
            $table->dropUnique('approval_flows_module_scope_unique');
            $table->dropColumn('unit_scope');
            $table->unique('module');
        });
    }
};
