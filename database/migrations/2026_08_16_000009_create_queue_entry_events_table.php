<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entry_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_entry_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('from_status', 20)->nullable(); // null for the initial check-in event
            $table->string('to_status', 20);
            // Null when the transition was automated (e.g. auto no-show timeout).
            $table->foreignId('triggered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamp('created_at');

            $table->index(['queue_entry_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entry_events');
    }
};
