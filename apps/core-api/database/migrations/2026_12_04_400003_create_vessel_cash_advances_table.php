<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_cash_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->string('period_month', 7)->index(); // YYYY-MM
            $table->string('type', 24); // cash_advance (CTM), slop_chest, radio_phone
            $table->string('description', 180);
            $table->decimal('amount', 12, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->date('transaction_date');
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_cash_advances');
    }
};
