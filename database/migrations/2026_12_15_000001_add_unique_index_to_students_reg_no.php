<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateNumbers = DB::table('students')
            ->select('reg_no')
            ->groupBy('reg_no')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('reg_no');

        if ($duplicateNumbers->isNotEmpty()) {
            throw new \RuntimeException(
                'Cannot add the unique student registration number index. Resolve duplicate reg_no values first: ' .
                $duplicateNumbers->implode(', ')
            );
        }

        Schema::table('students', function (Blueprint $table) {
            $table->unique('reg_no');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_reg_no_unique');
        });
    }
};
