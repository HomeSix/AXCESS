<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('original_shift_id')->constrained('shifts')->cascadeOnDelete();
            $table->foreignId('absent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('replacement_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('standby_duty_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('replacements');
    }
};
