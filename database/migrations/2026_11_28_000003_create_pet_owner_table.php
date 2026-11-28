<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Join table: a pet can have many owners, an owner can have many pets
        Schema::create('pet_owner', function (Blueprint $table) {
            $table->foreignId('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false); // main contact person
            $table->timestamps();

            $table->primary(['pet_id', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pet_owner');
    }
};
