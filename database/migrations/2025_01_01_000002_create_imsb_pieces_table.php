<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('imsb_pieces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imsb_job_id')->constrained('imsb_jobs')->cascadeOnDelete();

            // Round-trip identifier (model PK as string).
            $table->string('contactid');

            // Source model reference (nullable so jobs can be exercised
            // against ad-hoc data in tests).
            $table->string('source_type')->nullable();
            $table->string('source_id')->nullable();

            // Snapshot of submitted address (the exact values written to CSV).
            $table->string('name')->nullable();
            $table->string('company')->nullable();
            $table->string('urbanization')->nullable();
            $table->string('address')->nullable();
            $table->string('sec_address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip')->nullable();
            $table->string('city_state_zip')->nullable();

            // Returned IMb data.
            $table->string('encodedimbno')->nullable();
            $table->string('presorttrayid')->nullable();
            $table->string('presortdate')->nullable();

            // AMS verdict + corrected address payload.
            $table->string('ams_status', 16)->nullable();
            $table->json('corrected')->nullable();

            $table->timestamps();

            $table->unique(['imsb_job_id', 'contactid']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imsb_pieces');
    }
};
