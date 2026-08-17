<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\ThemeSetting;
use App\Services\ExecutiveSalesSummaryService;
use App\Services\CompanyService;
use App\Services\ThemeService;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ExecutiveSalesSummaryExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Requests\PaginateRequest;
use Dipokhalder\Settings\Facades\Settings;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;

class ExecutiveSummaryController extends AdminController
{
    protected ExecutiveSalesSummaryService $summaryService;
    protected CompanyService $companyService;
    protected ThemeService $themeService;

    public function __construct(
        ExecutiveSalesSummaryService $summaryService,
        CompanyService $companyService,
        ThemeService $themeService
    ) {
        parent::__construct();
        $this->summaryService = $summaryService;
        $this->companyService = $companyService;
        $this->themeService = $themeService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:executive-summary', only: ['index', 'export', 'pdf']),
        ];
    }

    /**
     * Get the executive sales summary.
     */
    public function index(PaginateRequest $request)
    {
        try {
            $summary = $this->summaryService->getSummary($request);
            return response()->json([
                'status' => true,
                'data' => $summary
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Export summary as Excel.
     */
    public function export(PaginateRequest $request)
    {
        try {
            return Excel::download(
                new ExecutiveSalesSummaryExport($this->summaryService, $request),
                'Executive-Sales-Summary.xlsx'
            );
        } catch (Exception $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Stream summary as PDF.
     */
    public function pdf(PaginateRequest $request)
    {
        try {
            // Convert Settings object to plain PHP array so blade can access keys
            $companyRaw = $this->companyService->list();
            $company = is_array($companyRaw) ? $companyRaw : (array) $companyRaw;

            $copyright = Settings::group('site')->get('site_copyright');

            $summary = $this->summaryService->getSummary($request);

            $from_date = $request->get('from_date') ? date('d M Y', strtotime($request->get('from_date'))) : 'N/A';
            $to_date   = $request->get('to_date')   ? date('d M Y', strtotime($request->get('to_date')))   : 'N/A';

            // Resolve branch name for PDF header
            $selectedBranchId = $request->get('branch_id');
            $branch_name = 'All Branches';
            if ($selectedBranchId && $selectedBranchId !== 'all') {
                $branch = \App\Models\Branch::find((int) $selectedBranchId);
                if ($branch) {
                    $branch_name = $branch->name;
                }
            }

            $pdf = Pdf::loadView('pdf.executive_sales_summary', array_merge([
                'company'     => $company,
                'copyright'   => $copyright,
                'from_date'   => $from_date,
                'to_date'     => $to_date,
                'branch_name' => $branch_name,
            ], $summary))->setPaper('a4');

            return response()->stream(
                fn() => print($pdf->output()),
                200,
                [
                    'Content-Type'        => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="executive_sales_summary.pdf"',
                ]
            );
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }
}
