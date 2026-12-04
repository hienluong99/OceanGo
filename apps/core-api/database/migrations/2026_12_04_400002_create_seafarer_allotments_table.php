<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seafarer_allotments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->string('beneficiary_name', 120);
            $table->string('bank_name', 120);
            $table->string('account_number', 60);
            $table->string('swift_code', 20)->nullable();
            $table->decimal('percentage', 5, 2)->nullable(); // e.g. 70.00%
            $table->decimal('fixed_amount', 12, 2)->nullable();
            $table->string('currency_code', 3)->default('USD');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seafarer_allotments');
    }
};
