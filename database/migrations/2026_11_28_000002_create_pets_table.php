<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('species', 30)->default('cat');
            $table->string('breed')->nullable();
            $table->enum('sex', ['male', 'female', 'unknown'])->default('unknown');
            $table->boolean('is_neutered')->default(false);
            $table->date('birth_date')->nullable();
            // true when the owner only gave an estimate (e.g. "about 2 years")
            $table->boolean('birth_date_estimated')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
