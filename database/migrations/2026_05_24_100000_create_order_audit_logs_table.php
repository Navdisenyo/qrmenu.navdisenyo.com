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
        Schema::create('order_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('table_session_id')->nullable();
            $table->unsignedBigInteger('order_item_id')->nullable();
            
            // e.g., 'item_added', 'item_removed', 'qty_changed', 'discount_changed', 'voided'
            $table->string('action_type');
            
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->string('reason', 700)->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_audit_logs');
    }
};
