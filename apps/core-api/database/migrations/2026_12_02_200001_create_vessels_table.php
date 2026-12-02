<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->string('imo_number', 7)->unique(); // 7-digit IMO Ship ID
            $table->string('mmsi', 9)->nullable()->unique();
            $table->string('call_sign', 16)->nullable();
            $table->string('name', 120);
            $table->foreignId('vessel_type_id')->constrained('vessel_types')->restrictOnDelete();
            $table->string('flag_iso2', 2)->index();
            $table->string('class_society', 40)->nullable(); // DNV, LR, NK, ABS, VR
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->unsignedInteger('dwt')->default(0); // Deadweight Tonnage (MT)
            $table->unsignedInteger('gross_tonnage')->default(0); // GT
            $table->unsignedInteger('net_tonnage')->nullable();
            $table->unsignedInteger('main_engine_kw')->default(0); // Propulsion power (kW)
            $table->string('main_engine_model', 100)->nullable();
            $table->string('status', 24)->default('active')->index(); // active, dry_dock, laid_up, sold
            $table->timestamps();

            $table->foreign('flag_iso2')->references('iso2')->on('countries')->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessels');
    }
};
