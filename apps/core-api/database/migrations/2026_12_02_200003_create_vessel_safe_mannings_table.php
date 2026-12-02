<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_safe_mannings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->unsignedTinyInteger('min_required_count')->default(1); // MSMC statutory minimum
            $table->unsignedTinyInteger('target_complement_count')->default(1); // Owner operational complement
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->unique(['vessel_id', 'rank_id']);
        });

        Schema::create('vessel_crew_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->date('sign_on_date');
            $table->date('expected_relief_date')->nullable();
            $table->date('sign_off_date')->nullable();
            $table->string('status', 20)->default('onboard')->index(); // planned, onboard, completed
            $table->timestamps();

            $table->index(['vessel_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_crew_assignments');
        Schema::dropIfExists('vessel_safe_mannings');
    }
};
