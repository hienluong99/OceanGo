<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_rest_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->date('record_date')->index();
            $table->json('slots'); // 48 integers (1 = Rest, 0 = Work)
            $table->decimal('total_rest_hours', 4, 1);
            $table->decimal('total_work_hours', 4, 1);
            $table->boolean('is_compliant')->default(true)->index();
            $table->json('violations')->nullable();
            $table->string('corrective_action', 255)->nullable();
            $table->timestamp('master_locked_at')->nullable();
            $table->timestamps();

            $table->unique(['seafarer_id', 'record_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_rest_records');
    }
};
