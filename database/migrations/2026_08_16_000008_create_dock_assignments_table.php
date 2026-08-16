<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dock_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_entry_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('dock_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('assigned_at');
            // Null while the truck still occupies the dock.
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['dock_id', 'released_at']);
            $table->index('queue_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dock_assignments');
    }
};
