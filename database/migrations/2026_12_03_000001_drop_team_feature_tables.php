<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the team feature's tables and the user's current team reference.
     */
    public function up(): void
    {
        Schema::dropIfExists('team_scopes');
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('team_members');

        if (Schema::hasColumn('users', 'current_team_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('current_team_id');
            });
        }

        Schema::dropIfExists('teams');
    }

    /**
     * The removed team feature cannot be restored automatically.
     */
    public function down(): void
    {
        //
    }
};
