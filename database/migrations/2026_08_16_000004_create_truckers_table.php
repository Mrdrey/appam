<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truckers', function (Blueprint $table) {
            $table->id();
            // Nullable: owner-operators may not belong to a carrier.
            $table->foreignId('carrier_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Identity
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone', 30)->unique(); // primary lookup key at the gate/kiosk
            $table->string('email')->nullable();
            $table->string('photo_path')->nullable();

            // Driving license
            $table->string('license_number', 50)->unique();
            $table->string('license_class', 10)->nullable();
            $table->date('license_expires_at')->nullable();

            // Government ID presented at the gate
            $table->string('id_document_type', 30)->nullable(); // e.g. national_id, passport
            $table->string('id_document_number', 50)->nullable();

            // Emergency contact
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();

            // Compliance / site access
            $table->boolean('is_blacklisted')->default(false)->index();
            $table->string('blacklist_reason')->nullable();
            $table->timestamp('safety_induction_at')->nullable();

            $table->timestamps();
            $table->softDeletes(); // keep queue history intact when a trucker is removed

            $table->index(['last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truckers');
    }
};
