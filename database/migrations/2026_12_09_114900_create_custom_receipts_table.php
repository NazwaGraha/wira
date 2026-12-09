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
        if (Schema::hasTable('custom_receipts')) {
            return;
        }

        Schema::create('custom_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 100)->unique();
            $table->string('header_title')->nullable();
            $table->string('document_title');
            $table->string('received_from');
            $table->string('institution_address')->nullable();
            $table->date('receipt_date');
            $table->string('payment_method', 100)->nullable();
            $table->string('status', 20)->default('verified'); // verified | pending
            $table->json('items');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('signer_label')->nullable();
            $table->string('signer_name')->nullable();
            $table->string('signer_subtitle')->nullable();
            $table->string('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_receipts');
    }
};
