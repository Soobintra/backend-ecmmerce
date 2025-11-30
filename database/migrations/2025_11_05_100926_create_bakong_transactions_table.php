<?php
// database/migrations/2025_11_05_000000_create_bakong_transactions_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('bakong_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('md5')->unique();
            $table->text('qr_string');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency')->default('KHR');
            $table->string('merchant_name')->nullable();
            $table->string('merchant_city')->nullable();
            $table->string('status')->default('PENDING'); // PENDING | PAID | FAILED
            $table->json('meta')->nullable(); // optional for extra payload
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('bakong_transactions');
    }
};

