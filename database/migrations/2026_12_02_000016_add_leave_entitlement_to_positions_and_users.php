<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->unsignedSmallInteger('leave_days')->default(14)->after('is_clinical');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('leave_entitlement_days')->nullable()->after('employment_type');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('leave_entitlement_days');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('leave_days');
        });
    }
};
