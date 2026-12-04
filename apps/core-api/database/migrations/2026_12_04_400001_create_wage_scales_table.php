<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wage_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->foreignId('vessel_type_id')->nullable()->constrained('vessel_types')->nullOnDelete();
            $table->decimal('basic_wage', 12, 2);
            $table->decimal('fixed_overtime', 12, 2)->default(0);
            $table->decimal('leave_pay', 12, 2)->default(0);
            $table->decimal('seniority_allowance', 12, 2)->default(0);
            $table->decimal('tanker_allowance', 12, 2)->default(0);
            $table->string('currency_code', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wage_scales');
    }
};
