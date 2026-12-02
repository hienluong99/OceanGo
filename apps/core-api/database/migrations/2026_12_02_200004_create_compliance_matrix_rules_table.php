<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_matrix_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->foreignId('vessel_type_id')->nullable()->constrained('vessel_types')->cascadeOnDelete();
            $table->string('flag_iso2', 2)->nullable()->index();
            $table->foreignId('rank_id')->nullable()->constrained('ranks')->cascadeOnDelete();
            $table->unsignedInteger('min_gt')->default(0);
            $table->unsignedInteger('min_engine_kw')->default(0);
            $table->foreignId('certificate_type_id')->constrained('certificate_types')->cascadeOnDelete();
            $table->unsignedSmallInteger('min_validity_days_on_join')->default(90);
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('flag_iso2')->references('iso2')->on('countries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_matrix_rules');
    }
};
