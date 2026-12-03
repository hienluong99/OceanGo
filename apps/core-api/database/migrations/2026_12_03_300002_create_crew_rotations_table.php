<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crew_rotations', function (Blueprint $table) {
            $table->id();
            $table->string('rotation_code', 40)->unique(); // e.g. ROT-2026-0001
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->string('port_unlocode', 5)->nullable();
            $table->date('planned_date')->index();
            $table->foreignId('joining_seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->foreignId('off_signing_seafarer_id')->nullable()->constrained('seafarers')->nullOnDelete();
            $table->foreignId('sea_contract_id')->nullable()->constrained('seafarer_contracts')->nullOnDelete();
            $table->string('port_agent_name', 120)->nullable();
            $table->string('port_agent_contact', 120)->nullable();
            $table->string('flight_reference', 80)->nullable();
            $table->string('ok_to_board_status', 20)->default('pending'); // pending, issued, not_required
            $table->string('visa_status', 20)->default('pending'); // pending, approved, not_required
            $table->string('status', 20)->default('draft')->index(); // draft, approved, executed, cancelled
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('port_unlocode')->references('unlocode')->on('ports')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_rotations');
    }
};
