<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_statutory_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->string('code', 32)->index(); // SMC, DOC, IOPP, ISSC, LOAD_LINE, CLASS, MSMC
            $table->string('name', 150);
            $table->string('certificate_number', 80);
            $table->string('issuing_authority', 120)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->date('next_survey_date')->nullable();
            $table->string('survey_type', 24)->nullable(); // annual, intermediate, special
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_statutory_certificates');
    }
};
