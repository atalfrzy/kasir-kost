<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            $table->string('idempotency_key')->unique();
            $table->string('customer_name');
            $table->string('room_number', 30)->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('total');
            $table->unsignedInteger('total_cost');
            $table->integer('profit');
            $table->unsignedInteger('paid_amount');
            $table->unsignedInteger('change_amount');
            $table->string('payment_method')->default('cash');
            $table->timestamps();
            $table->index(['created_at', 'total']);
        });

        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('cost_price');
            $table->unsignedInteger('selling_price');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal');
            $table->integer('profit');
            $table->unsignedInteger('stock_remaining');
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
        Schema::dropIfExists('transactions');
    }
};
