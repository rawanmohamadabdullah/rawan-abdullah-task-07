<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            // One record per appointment. The doctor is read through the appointment.
            $table->foreignId('appointment_id')->unique()->constrained()->restrictOnDelete();
            $table->text('diagnosis');
            $table->text('prescription')->nullable();
            $table->text('procedures')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
