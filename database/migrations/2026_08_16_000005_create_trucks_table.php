<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trucks', function (Blueprint $table) {
            $table->id();
            // Nullable: owner-operator trucks have no carrier.
            $table->foreignId('carrier_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('plate_number', 20)->unique();
            $table->string('trailer_plate_number', 20)->nullable();
            // Backed by App\Enums\TruckType: box | flatbed | reefer | tanker | container | van
            $table->string('type', 20)->index();
            $table->decimal('capacity_kg', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trucks');
    }
};
