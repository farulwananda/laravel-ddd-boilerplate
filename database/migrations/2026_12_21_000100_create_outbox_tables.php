<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->ulid('message_id')->unique();
            $table->string('name')->index();
            $table->json('payload');
            $table->timestamp('occurred_at');
            $table->timestamp('relayed_at')->nullable()->index();
        });

        Schema::create('processed_messages', function (Blueprint $table) {
            $table->id();
            $table->string('consumer');
            $table->ulid('message_id');
            $table->timestamp('processed_at')->index();
            $table->unique(['consumer', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_messages');
        Schema::dropIfExists('outbox_messages');
    }
};
