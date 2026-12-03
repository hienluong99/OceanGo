<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crew_change_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_rotation_id')->constrained('crew_rotations')->cascadeOnDelete();
            $table->string('item_code', 40);
            $table->string('title', 160);
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_change_checklists');
    }
};
