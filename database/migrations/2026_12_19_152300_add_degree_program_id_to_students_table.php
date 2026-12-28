<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'degree_program_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->foreignId('degree_program_id')
                    ->nullable()
                    ->constrained()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'degree_program_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropConstrainedForeignId('degree_program_id');
            });
        }
    }
};
