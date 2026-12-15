<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->unsignedTinyInteger('credits');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('course_degree_program', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('degree_program_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'degree_program_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_degree_program');
        Schema::dropIfExists('courses');
    }
};
