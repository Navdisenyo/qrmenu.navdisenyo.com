<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('branch_printers')) {
            Schema::create('branch_printers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
                $table->string('invoice_printer')->nullable()->default('Thermal Printer');
                $table->string('kot_printer')->nullable()->default('KOT Printer');
                $table->string('bar_printer')->nullable()->default('Bar Printer');
                $table->string('width')->default('80mm'); // 58mm or 80mm
                $table->boolean('enabled')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('branch_printers');
    }
};
