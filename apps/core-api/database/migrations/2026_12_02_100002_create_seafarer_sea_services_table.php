<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seafarer_sea_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->string('vessel_name', 120);
            $table->string('imo_number', 10)->nullable()->index();
            $table->foreignId('vessel_type_id')->constrained('vessel_types')->restrictOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->string('flag_iso2', 2)->nullable();
            $table->unsignedInteger('gross_tonnage')->nullable();
            $table->unsignedInteger('engine_kw')->nullable();
            $table->date('sign_on_date');
            $table->date('sign_off_date')->nullable();
            $table->string('sign_off_reason', 60)->nullable(); // contract_completed, medical, promotion, mutual
            $table->string('company_name', 120)->nullable();
            $table->timestamps();

            $table->foreign('flag_iso2')->references('iso2')->on('countries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seafarer_sea_services');
    }
};
