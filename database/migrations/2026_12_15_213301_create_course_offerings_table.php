<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('degree_program_id')->constrained()->restrictOnDelete();
            $table->foreignId('lecturer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('academic_year', 9);
            $table->unsignedTinyInteger('semester');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamps();
            $table->unique(
                ['course_id', 'degree_program_id', 'academic_year', 'semester'],
                'course_offerings_unique_term'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_offerings');
    }
};
