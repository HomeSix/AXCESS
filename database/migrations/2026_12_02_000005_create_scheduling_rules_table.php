<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduling_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('default_shift_minutes')->default(600);
            $table->unsignedSmallInteger('break_minutes')->default(60);
            $table->unsignedSmallInteger('min_shift_minutes')->default(240);
            $table->unsignedSmallInteger('max_shift_minutes')->default(720);
            $table->unsignedTinyInteger('normal_min_doctor')->default(1);
            $table->unsignedTinyInteger('normal_min_nurse')->default(2);
            $table->unsignedTinyInteger('break_min_doctor')->default(1);
            $table->unsignedTinyInteger('break_min_nurse')->default(1);
            $table->unsignedSmallInteger('max_weekly_minutes')->default(2700);
            $table->unsignedSmallInteger('min_rest_minutes')->default(480);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduling_rules');
    }
};
