<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scheduling_rules', function (Blueprint $table) {
            $table->dropColumn([
                'normal_min_doctor',
                'normal_min_nurse',
                'break_min_doctor',
                'break_min_nurse',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('scheduling_rules', function (Blueprint $table) {
            $table->unsignedTinyInteger('normal_min_doctor')->default(1);
            $table->unsignedTinyInteger('normal_min_nurse')->default(2);
            $table->unsignedTinyInteger('break_min_doctor')->default(1);
            $table->unsignedTinyInteger('break_min_nurse')->default(1);
        });
    }
};
