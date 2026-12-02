<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ranks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique(); // MST, CO, 2O, CE, 2E, AB, etc.
            $table->string('name', 100);
            $table->string('department', 20)->index(); // deck, engine, catering
            $table->string('level', 20); // management, operational, support
            $table->boolean('is_officer')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ranks');
    }
};
