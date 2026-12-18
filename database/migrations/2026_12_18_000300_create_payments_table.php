<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign keys point into the Order (orders) and Auth (users) modules, so those
 * migrations must run first; their file names sort before this one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Public ids of the order and customer, copied on create so the API can show them without reading other modules.
            $table->ulid('order_public_id')->index();
            $table->ulid('user_public_id');
            $table->string('reference')->unique();
            $table->string('method');
            $table->string('bank')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status')->index();
            // DOKU customerNo of a VA payment: random digits, so the VA number does not reveal how many payments exist.
            $table->string('virtual_account_customer_number', 10)->nullable()->unique();
            $table->string('virtual_account_number')->nullable()->index();
            $table->text('qr_content')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
