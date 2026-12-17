<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_treatment_id')->constrained()->cascadeOnDelete();
            // restrictOnDelete: a drug used in a record cannot be deleted by accident
            $table->foreignId('drug_id')->constrained()->restrictOnDelete();
            $table->decimal('dose_amount', 10, 2)->nullable();    // 500
            $table->string('dose_unit', 20)->nullable();          // mg, tab, ml ...
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('drug_id'); // useful later for inventory and reports
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_items');
    }
};
