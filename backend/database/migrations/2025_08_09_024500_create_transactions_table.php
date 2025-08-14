<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Polymorphic relationship columns for linking to any model
            $table->morphs('transactable');
            
            // Financial data with precision for monetary values
            $table->decimal('amount', 10, 2);
            
            // Transaction type and status enums
            $table->enum('type', ['payment', 'payout', 'refund']);
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            
            // Reference and description for tracking and audit
            $table->string('reference')->nullable()->index();
            $table->string('description')->nullable();
            
            $table->timestamps();
            
            // Additional indexes for performance
            $table->index(['user_id', 'status']);
            $table->index(['type', 'status']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
    }
};




