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
        if (Schema::hasTable('competition_sponsors')) {
            return;
        }

        Schema::create('competition_sponsors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_event_id')->constrained('competition_events')->cascadeOnDelete();
            $table->string('name');
            $table->string('subtitle')->nullable();
            $table->string('tier', 30)->default('supporting');
            $table->string('logo_path');
            $table->string('website_url')->nullable();
            $table->integer('order_position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_sponsors');
    }
};
