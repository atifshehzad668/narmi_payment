<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_id')->nullable()->unique()->comment('Narmi payment ID');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('from_account_id');
            $table->string('to_account_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->enum('status', ['CREATED', 'PENDING', 'PROCESSING', 'COMPLETED', 'FAILED', 'CANCELLED'])->default('CREATED');
            $table->enum('type', ['ACH', 'WIRE', 'INTERNAL'])->default('ACH');
            $table->string('description')->nullable();
            $table->string('recipient_name')->nullable();
            $table->json('meta')->nullable()->comment('Additional metadata from Narmi');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();
            
            // Indexes for better query performance
            $table->index('payment_id');
            $table->index('user_id');
            $table->index('status');
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
