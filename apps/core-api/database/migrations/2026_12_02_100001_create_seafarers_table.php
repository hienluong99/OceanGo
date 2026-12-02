<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seafarers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('seafarer_code', 32)->unique(); // e.g. OG-SF-0001
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->date('date_of_birth');
            $table->string('nationality_iso2', 2)->index();
            $table->foreignId('rank_id')->constrained('ranks')->restrictOnDelete();
            $table->string('seaman_book_number', 50)->nullable()->index();
            $table->string('passport_number', 50)->nullable()->index();
            $table->string('home_airport', 10)->nullable(); // IATA e.g. SGN, HAN, MNL
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable()->index();
            $table->string('next_of_kin_name', 120)->nullable();
            $table->string('next_of_kin_phone', 30)->nullable();
            $table->string('next_of_kin_relation', 40)->nullable();
            $table->string('status', 20)->default('applicant')->index(); // applicant, pool, planned, onboard, on_leave, terminated
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('nationality_iso2')->references('iso2')->on('countries')->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seafarers');
    }
};
