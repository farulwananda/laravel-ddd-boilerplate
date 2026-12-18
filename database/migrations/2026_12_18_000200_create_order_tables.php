<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign keys point into the Auth (users) and Catalog (products) modules, so those
 * migrations must run first; their file names sort before this one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Public id of the customer, copied on create so the API can show it without reading the Auth module.
            $table->ulid('user_public_id')->index();
            $table->string('number')->unique();
            $table->string('status')->index();
            $table->unsignedBigInteger('total_amount');
            // Pay by this time, or the order expires and its stock goes back (orders:expire).
            $table->timestamp('expires_at')->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Nullable so a product can be deleted; the line keeps its name and price snapshot.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->ulid('product_public_id');
            $table->string('product_name');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
