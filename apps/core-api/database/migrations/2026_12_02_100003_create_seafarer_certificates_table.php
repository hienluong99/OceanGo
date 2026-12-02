<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seafarer_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seafarer_id')->constrained('seafarers')->cascadeOnDelete();
            $table->foreignId('certificate_type_id')->constrained('certificate_types')->restrictOnDelete();
            $table->string('certificate_number', 80);
            $table->string('issuing_country_iso2', 2)->nullable();
            $table->string('issuing_authority', 150)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->boolean('is_lifetime')->default(false);
            $table->string('s3_key', 255)->nullable();
            $table->string('file_name', 180)->nullable();
            $table->string('mime_type', 80)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_current')->default(true)->index();
            $table->foreignId('replaced_by_id')->nullable()->constrained('seafarer_certificates')->nullOnDelete();
            $table->string('status', 24)->default('valid')->index(); // valid, expiring_soon, expired, pending_ocr
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('issuing_country_iso2')->references('iso2')->on('countries')->nullOnDelete();
            $table->index(['seafarer_id', 'certificate_type_id', 'is_current'], 'idx_seafarer_cert_current');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seafarer_certificates');
    }
};
