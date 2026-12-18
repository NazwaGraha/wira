<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competition_events', function (Blueprint $table) {
            if (! Schema::hasColumn('competition_events', 'winner_decree_config')) {
                $table->json('winner_decree_config')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('competition_events', function (Blueprint $table) {
            if (Schema::hasColumn('competition_events', 'winner_decree_config')) {
                $table->dropColumn('winner_decree_config');
            }
        });
    }
};
