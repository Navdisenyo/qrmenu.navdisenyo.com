<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('dining_table_id')->constrained('dining_tables');
            $table->string('session_code', 50)->unique();
            $table->enum('status', ['open', 'kot_sent', 'billing', 'paid', 'closed'])->default('open');
            $table->decimal('subtotal', 19, 6)->default(0);
            $table->decimal('total_tax', 19, 6)->default(0);
            $table->decimal('discount', 19, 6)->default(0);
            $table->decimal('total', 19, 6)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->string('creator_type')->nullable();
            $table->bigInteger('creator_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_sessions');
    }
};
