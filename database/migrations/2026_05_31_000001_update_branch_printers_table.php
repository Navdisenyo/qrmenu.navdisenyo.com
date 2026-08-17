<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Replace the old flat-column design with a per-printer-row design
        Schema::table('branch_printers', function (Blueprint $table) {
            // Drop old flat columns if they exist
            if (Schema::hasColumn('branch_printers', 'invoice_printer')) {
                $table->dropColumn(['invoice_printer', 'kot_printer', 'bar_printer', 'width']);
            }

            // New columns (only if they don't already exist)
            if (!Schema::hasColumn('branch_printers', 'printer_name')) {
                $table->string('printer_name')->default('Thermal Printer')->after('branch_id');
            }
            if (!Schema::hasColumn('branch_printers', 'printer_type')) {
                $table->string('printer_type')->default('usb')->after('printer_name')
                    ->comment('usb | lan | wifi');
            }
            if (!Schema::hasColumn('branch_printers', 'printer_role')) {
                $table->string('printer_role')->default('invoice')->after('printer_type')
                    ->comment('invoice | kot | bar');
            }
            if (!Schema::hasColumn('branch_printers', 'printer_ip')) {
                $table->string('printer_ip')->nullable()->after('printer_role')
                    ->comment('IP address for LAN/WiFi printers');
            }
            if (!Schema::hasColumn('branch_printers', 'printer_port')) {
                $table->integer('printer_port')->default(9100)->after('printer_ip')
                    ->comment('TCP port, default 9100 for most thermal printers');
            }
            if (!Schema::hasColumn('branch_printers', 'paper_width')) {
                $table->string('paper_width')->default('80mm')->after('printer_port')
                    ->comment('58mm | 80mm');
            }
            if (!Schema::hasColumn('branch_printers', 'charset')) {
                $table->string('charset')->default('PC437_USA')->after('paper_width');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branch_printers', function (Blueprint $table) {
            $table->dropColumn([
                'printer_name', 'printer_type', 'printer_role',
                'printer_ip', 'printer_port', 'paper_width', 'charset',
            ]);
            $table->string('invoice_printer')->nullable()->default('Thermal Printer');
            $table->string('kot_printer')->nullable()->default('KOT Printer');
            $table->string('bar_printer')->nullable()->default('Bar Printer');
            $table->string('width')->default('80mm');
        });
    }
};
