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
        if (Schema::hasTable('competition_registrations')) {
            Schema::table('competition_registrations', function (Blueprint $table) {
                $table->text('school_name')->change();
                $table->text('advisor_name')->change();
                $table->text('advisor_phone')->change();
                $table->text('advisor_email')->nullable()->change();
                $table->text('school_address')->nullable()->change();
            });
        }

        if (Schema::hasTable('competition_participant_teams')) {
            Schema::table('competition_participant_teams', function (Blueprint $table) {
                $table->text('team_name')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('competition_registrations')) {
            Schema::table('competition_registrations', function (Blueprint $table) {
                $table->string('school_name')->change();
                $table->string('advisor_name')->change();
                $table->string('advisor_phone')->change();
                $table->string('advisor_email')->nullable()->change();
            });
        }

        if (Schema::hasTable('competition_participant_teams')) {
            Schema::table('competition_participant_teams', function (Blueprint $table) {
                $table->string('team_name')->change();
            });
        }
    }
};
