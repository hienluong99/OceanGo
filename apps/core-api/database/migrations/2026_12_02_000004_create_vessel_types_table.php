<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique(); // BULK, CONT, OIL_TANKER, LNG, etc.
            $table->string('name', 120);
            $table->string('category', 30); // dry, tanker, gas, specialized
            $table->boolean('requires_tanker_endorsement')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_types');
    }
};
