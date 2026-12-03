<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seafarer_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number', 40)->unique(); // e.g. SEA-2026-0001
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->date('contract_start_date');
            $table->unsignedTinyInteger('duration_months')->default(6); // MLC 2006 max <= 11
            $table->date('contract_end_date');
            $table->decimal('basic_wage', 12, 2)->default(0);
            $table->string('currency_code', 3)->default('USD');
            $table->string('repatriation_port_unlocode', 5)->nullable();
            $table->string('cba_reference', 100)->nullable(); // ITF / IBF CBA
            $table->string('status', 20)->default('draft')->index(); // draft, signed, active, completed, terminated
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('repatriation_port_unlocode')->references('unlocode')->on('ports')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seafarer_contracts');
    }
};
