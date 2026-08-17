<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\BranchPrinter;
use App\Models\DefaultAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class BranchPrinterController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    private function cleanDatabaseSchema()
    {
        try {
            if (Schema::hasTable('branch_printers')) {
                Schema::table('branch_printers', function ($table) {
                    if (Schema::hasColumn('branch_printers', 'device_name')) {
                        $table->dropColumn('device_name');
                    }
                    if (Schema::hasColumn('branch_printers', 'is_default')) {
                        $table->dropColumn('is_default');
                    }
                });
            }
        } catch (Exception $e) {
            // Suppress error if columns already dropped
        }
    }

    public function index(Request $request)
    {
        $this->cleanDatabaseSchema();

        $branchId = $request->query('branch_id');
        if (blank($branchId)) {
            $default = DefaultAccess::where(['user_id' => Auth::id(), 'name' => 'branch_id'])->first();
            $branchId = $default ? $default->default_id : Auth::user()->branch_id ?? 1;
        }

        $printers = BranchPrinter::where('branch_id', $branchId)->get();

        return response()->json([
            'status' => true,
            'data' => $printers
        ]);
    }

    public function store(Request $request)
    {
        $this->cleanDatabaseSchema();

        $request->validate([
            'id' => 'nullable|integer',
            'branch_id' => 'required|integer',
            'printer_name' => 'required|string|max:255',
            'printer_type' => 'required|string|in:usb,lan,wifi',
            'printer_role' => 'required|string|in:invoice,kot,bar',
            'printer_ip' => 'nullable|string|max:255',
            'printer_port' => 'nullable|integer',
            'paper_width' => 'required|string|max:255',
            'charset' => 'nullable|string|max:255',
        ]);

        $printer = BranchPrinter::updateOrCreate(
            [
                'id' => $request->id
            ],
            [
                'branch_id' => $request->branch_id,
                'printer_name' => $request->printer_name,
                'printer_type' => $request->printer_type,
                'printer_role' => $request->printer_role,
                'printer_ip' => $request->printer_ip,
                'printer_port' => $request->printer_port,
                'paper_width' => $request->paper_width,
                'charset' => $request->charset ?? 'PC437_USA'
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Branch printer saved successfully.',
            'data' => $printer
        ]);
    }

    public function destroy($id)
    {
        $this->cleanDatabaseSchema();

        $printer = BranchPrinter::findOrFail($id);
        $printer->delete();

        return response()->json([
            'status' => true,
            'message' => 'Branch printer deleted successfully.'
        ]);
    }
}
