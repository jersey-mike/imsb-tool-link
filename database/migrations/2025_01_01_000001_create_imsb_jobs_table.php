<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('imsb_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('exportable_type');
            $table->unsignedInteger('piece_count')->default(0);
            $table->string('status', 32)->default('draft');
            $table->string('file_path')->nullable();
            $table->json('options')->nullable();
            $table->json('warnings')->nullable();
            $table->timestamp('exported_at')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imsb_jobs');
    }
};
