<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_treatments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['injection', 'compound', 'single'])->default('compound');
            // e.g. "10 cap / s2dd": quantity 10, unit cap, 2 times per day, 1 cap per time
            $table->decimal('quantity', 8, 2)->nullable();
            $table->string('quantity_unit', 20)->nullable();      // cap, tab, bks, ml ...
            $table->unsignedTinyInteger('times_per_day')->nullable();
            $table->decimal('amount_per_dose', 8, 2)->nullable(); // in quantity_unit, per time
            $table->text('instructions')->nullable();             // e.g. "after meals"
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['visit_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_treatments');
    }
};
