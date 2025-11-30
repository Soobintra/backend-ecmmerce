<?php

// database/migrations/2025_09_02_000000_create_batches_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();

            // tie to product (product -> category_id, unit_id already exist)
            $table->foreignId('product_id')
                  ->constrained()
                  ->cascadeOnUpdate()
                  ->restrictOnDelete();

            $table->string('batch_no', 100);
            $table->date('mfg_date')->nullable();
            $table->date('exp_date')->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->string('location', 100)->nullable();
            $table->text('notes')->nullable();

            // manual override for status: null | 'Quarantined' | 'Discarded'
            $table->string('status_override', 20)->nullable();

            $table->timestamps();

            $table->unique(['product_id','batch_no']); // avoid duplicate batch per product
            $table->index('exp_date');
        });
    }

    public function down(): void {
        Schema::dropIfExists('batches');
    }
};
