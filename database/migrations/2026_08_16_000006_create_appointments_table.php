<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('carrier_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            // Nullable: the carrier may book before assigning a driver/truck.
            $table->foreignId('trucker_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->foreignId('truck_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->foreignId('preferred_dock_id')
                ->nullable()
                ->constrained('docks')
                ->nullOnDelete();

            // Backed by App\Enums\AppointmentPurpose: delivery | pickup
            $table->string('purpose', 20);
            // PO / SO / ASN number the load is tied to.
            $table->string('reference_number', 50)->nullable()->index();
            $table->timestamp('scheduled_start_at');
            $table->timestamp('scheduled_end_at');
            // Backed by App\Enums\AppointmentStatus:
            // scheduled | confirmed | checked_in | completed | cancelled | no_show
            $table->string('status', 20)->default('scheduled');
            $table->unsignedSmallInteger('expected_pallets')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['warehouse_id', 'scheduled_start_at']);
            $table->index(['warehouse_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
