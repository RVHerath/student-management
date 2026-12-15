<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('description');
            $table->string('term', 30)->nullable();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('LKR');
            $table->date('due_date')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')->constrained()->restrictOnDelete();
            $table->string('order_id', 40)->unique();
            $table->string('provider_payment_id')->nullable()->unique();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('LKR');
            $table->string('provider', 30)->default('payhere');
            $table->enum('status', ['pending', 'paid', 'cancelled', 'failed', 'charged_back'])
                ->default('pending');
            $table->string('method', 30)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_invoices');
    }
};
