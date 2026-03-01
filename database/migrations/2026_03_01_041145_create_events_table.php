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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->string('source', 50)->index();
            $table->string('external_event_id')->nullable();
            $table->char('payload_hash', 64);
            $table->string('status', 50)->index();
            $table->unsignedTinyInteger('score')->nullable()->index();
            $table->string('routing_lane', 50)->nullable()->index();
            $table->timestamp('occurred_at')->nullable()->index();
            $table->timestamp('received_at')->index();
            $table->json('raw_payload');
            $table->json('normalized_payload')->nullable();
            $table->json('enrichment_payload')->nullable();
            $table->json('score_breakdown')->nullable();
            $table->json('error_details')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_event_id']);
            $table->unique(['source', 'payload_hash']);
            $table->index(['source', 'status', 'occurred_at']);
            $table->index(['status', 'score', 'occurred_at']);
            $table->index(['source', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
