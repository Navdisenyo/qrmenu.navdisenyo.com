<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Models\ThemeSetting;
use App\Services\CompanyService;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Requests\PaginateRequest;
use Dipokhalder\Settings\Facades\Settings;
use Illuminate\Routing\Controllers\Middleware;
use App\Services\OnlineSaleReportService;
use App\Http\Resources\OnlineSaleReportResource;
use App\Exports\OnlineSaleReportExport;
use Illuminate\Support\Facades\Auth;

class OnlineSaleReportController extends AdminController
{
    private OnlineSaleReportService $onlineSaleReportService;
    private CompanyService $companyService;

    public function __construct(OnlineSaleReportService $onlineSaleReportService, CompanyService $companyService)
    {
        parent::__construct();
        $this->onlineSaleReportService = $onlineSaleReportService;
        $this->companyService = $companyService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:online-sale-report', only: ['index', 'export', 'pdf', 'overview', 'destroy']),
        ];
    }

    public function index(PaginateRequest $request): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return OnlineSaleReportResource::collection($this->onlineSaleReportService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function export(PaginateRequest $request): \Illuminate\Http\Response | \Symfony\Component\HttpFoundation\BinaryFileResponse | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return Excel::download(new OnlineSaleReportExport($this->onlineSaleReportService, $request), 'Online-Sales-Report.xlsx');
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function pdf(PaginateRequest $request): mixed
    {
        try {
            $company = $this->companyService->list();
            $theme_logo = ThemeSetting::where(['key' => 'theme_logo'])->first()?->logo;
            $copyright = Settings::group('site')->get('site_copyright');
            
            // Getting paginated/all data
            $orders = $this->onlineSaleReportService->list($request);
            $overview = $this->onlineSaleReportService->overview($request);

            $pdf = Pdf::loadView('pdf.online_sale_report', compact('company', 'theme_logo', 'orders', 'overview', 'copyright'))
                ->setPaper('a4');
            return response()->stream(
                fn() => print($pdf->output()),
                200,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="online_sales_report.pdf"',
                ]
            );
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function overview(PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|array|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return response()->json(['data' => $this->onlineSaleReportService->overview($request)]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Order $order, Request $request): \Illuminate\Http\Response | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $request->validate(['reason' => 'required|string|max:1000']);
            $this->onlineSaleReportService->voidOrder($order, $request->reason, Auth::id());
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
