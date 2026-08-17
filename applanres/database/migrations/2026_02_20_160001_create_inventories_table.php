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
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 190);
            $table->string('sku', 80)->nullable();
            $table->string('unit', 60)->nullable();
            $table->decimal('stock_quantity', 15, 2)->default(0);
            $table->decimal('alert_quantity', 15, 2)->default(0);
            $table->tinyInteger('status')->unsigned()->default(5)->comment('5=Active, 10=Inactive');
            $table->timestamps();

            $table->unique(['branch_id', 'name']);
            $table->unique(['branch_id', 'sku']);
            $table->index(['branch_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};

