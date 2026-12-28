<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->string('dean_name')->nullable()->after('description');
            $table->string('email')->nullable()->after('dean_name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('logo')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropColumn(['dean_name', 'email', 'phone', 'logo']);
        });
    }
};
