<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->date('registered_at');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('barcode', 50)->unique();
            $table->string('name')->index();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unit', 30)->default('pcs');
            $table->unsignedBigInteger('sell_price')->default(0);
            $table->unsignedBigInteger('buy_price')->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            $table->date('expires_at')->nullable()->index();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->integer('quantity');
            $table->unsignedInteger('balance');
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('vendor_name');
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('receipt')->nullable();
            $table->text('note')->nullable();
            $table->boolean('ppn')->default(false);
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->dateTime('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity');
            $table->string('unit', 30);
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('total');
        });
    }

    public function down(): void
    {
        foreach (['purchase_items', 'purchases', 'stock_movements', 'products', 'categories', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
