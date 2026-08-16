<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')
                ->constrained()
                ->cascadeOnDelete();
            // Nullable: walk-in trucks have no appointment.
            $table->foreignId('appointment_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            // Restrict: a trucker/truck with queue history must not be hard-deleted.
            $table->foreignId('trucker_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('truck_id')
                ->constrained()
                ->restrictOnDelete();

            // Ticket identity: sequence resets daily per warehouse ("A-042").
            $table->date('queue_date');
            $table->unsignedInteger('sequence');
            $table->string('ticket_number', 20);

            // Backed by App\Enums\QueuePurpose: delivery | pickup
            $table->string('purpose', 20);
            // Higher jumps the queue (e.g. reefer with cold chain risk). Default 0.
            $table->smallInteger('priority')->default(0);
            // Backed by App\Enums\QueueStatus:
            // waiting | called | at_dock | in_progress | completed | cancelled | no_show
            $table->string('status', 20)->default('waiting');

            // Lifecycle timestamps: each transition stamps one column, enabling
            // wait-time and turnaround KPIs without scanning the events table.
            $table->timestamp('checked_in_at');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('docked_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('exited_at')->nullable();

            $table->string('cancellation_reason')->nullable();
            // Where the check-in happened: gate | kiosk | mobile | staff
            $table->string('check_in_source', 20)->default('gate');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'queue_date', 'ticket_number']);
            // Serves the live queue board: active entries ordered by priority/sequence.
            $table->index(['warehouse_id', 'status', 'priority', 'sequence']);
            $table->index(['trucker_id', 'queue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
