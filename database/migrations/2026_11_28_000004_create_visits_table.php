<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: a pet with medical history cannot be removed by accident
            $table->foreignId('pet_id')->constrained()->restrictOnDelete();
            $table->date('visit_date');
            $table->decimal('weight_kg', 5, 2)->nullable();       // taken every visit
            $table->decimal('temperature_c', 4, 1)->nullable();   // sometimes
            $table->text('anamnesis');
            $table->text('clinical_findings')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('treatment')->nullable();                // treatment / medication
            $table->date('next_visit_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pet_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
