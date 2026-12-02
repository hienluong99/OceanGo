<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ports', function (Blueprint $table) {
            $table->id();
            $table->string('unlocode', 5)->unique(); // e.g. VNSGN, SGSIN, NLRTM
            $table->string('country_iso2', 2)->index();
            $table->string('name', 150);
            $table->string('timezone', 64)->default('UTC');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_eca_zone')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('country_iso2')->references('iso2')->on('countries')->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ports');
    }
};
