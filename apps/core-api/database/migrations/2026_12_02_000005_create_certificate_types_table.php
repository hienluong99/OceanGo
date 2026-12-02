<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->string('category', 30)->index(); // coc, cop, flag_endorsement, medical, travel, safety
            $table->string('stcw_regulation', 40)->nullable(); // e.g. II/2, VI/1, V/1-1
            $table->boolean('is_mandatory_all')->default(false);
            $table->unsignedSmallInteger('default_validity_months')->nullable(); // null = unlimited
            $table->unsignedSmallInteger('alert_days_before')->default(90);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_types');
    }
};
