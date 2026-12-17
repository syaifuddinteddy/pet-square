<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drugs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('default_unit', 20)->nullable(); // e.g. mg, tab, ml
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Case-insensitive unique name on PostgreSQL: "Dexa" and "dexa" are the same drug
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX drugs_name_lower_unique ON drugs (LOWER(name))');
        } else {
            Schema::table('drugs', fn (Blueprint $table) => $table->unique('name'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('drugs');
    }
};
