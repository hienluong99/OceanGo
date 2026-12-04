<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('run_code', 40)->unique(); // e.g. PB-9788021-2026-12
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->string('period_month', 7)->index(); // YYYY-MM
            $table->unsignedTinyInteger('war_risk_days')->default(0);
            $table->string('currency_code', 3)->default('USD');
            $table->decimal('total_gross', 14, 2)->default(0);
            $table->decimal('total_allotments', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('total_net_onboard', 14, 2)->default(0);
            $table->string('status', 20)->default('draft')->index(); // draft, approved, paid
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['vessel_id', 'period_month']);
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->unsignedTinyInteger('days_onboard');
            $table->unsignedTinyInteger('days_in_month');
            $table->decimal('pro_rata_basic', 12, 2)->default(0);
            $table->decimal('pro_rata_fot', 12, 2)->default(0);
            $table->decimal('leave_pay', 12, 2)->default(0);
            $table->decimal('allowances', 12, 2)->default(0);
            $table->unsignedTinyInteger('war_risk_days')->default(0);
            $table->decimal('war_risk_bonus', 12, 2)->default(0);
            $table->decimal('gross_pay', 12, 2)->default(0);
            $table->decimal('allotment_deduction', 12, 2)->default(0);
            $table->decimal('ctm_deduction', 12, 2)->default(0);
            $table->decimal('slop_chest_deduction', 12, 2)->default(0);
            $table->decimal('net_payable_onboard', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['payroll_run_id', 'seafarer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
    }
};
