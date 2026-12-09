<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staffing_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('normal_min')->default(1);
            $table->unsignedTinyInteger('break_min')->default(0);
            $table->timestamps();

            $table->unique(['branch_id', 'department_id', 'position_id'], 'staffing_req_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staffing_requirements');
    }
};
