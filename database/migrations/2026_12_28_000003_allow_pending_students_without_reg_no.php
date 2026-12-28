<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('reg_no')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('students')->whereNull('reg_no')->exists()) {
            throw new RuntimeException('Assign student IDs before rolling back this migration.');
        }

        Schema::table('students', function (Blueprint $table) {
            $table->string('reg_no')->nullable(false)->change();
        });
    }
};
