<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('name')->default('FoodScan Print Agent');
            // 64-char hex token — generated on first registration
            $table->string('token', 64)->unique();
            $table->string('agent_version')->nullable();
            // online | offline
            $table->string('status')->default('offline');
            $table->string('ip_address')->nullable();
            $table->string('hostname')->nullable();
            $table->json('printer_list')->nullable()->comment('Printers discovered by agent');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_agents');
    }
};
