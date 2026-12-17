<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('competition_events') && ! Schema::hasColumn('competition_events', 'is_jury_score_photo_visible')) {
            Schema::table('competition_events', function (Blueprint $table) {
                $table->boolean('is_jury_score_photo_visible')->default(true)->after('is_btn_handbook_visible');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('competition_events') && Schema::hasColumn('competition_events', 'is_jury_score_photo_visible')) {
            Schema::table('competition_events', function (Blueprint $table) {
                $table->dropColumn('is_jury_score_photo_visible');
            });
        }
    }
};
