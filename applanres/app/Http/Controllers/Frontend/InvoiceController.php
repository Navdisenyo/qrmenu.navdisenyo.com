<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ThemeSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\CompanyService;
use Exception;

class InvoiceController extends Controller
{
    private CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    public function show($order_serial_no)
    {
        try {
            $order = Order::with(['orderItems', 'user', 'branch', 'transaction'])->where('order_serial_no', $order_serial_no)->firstOrFail();

            $company = $this->companyService->list();
            $theme_logo = ThemeSetting::where(['key' => 'theme_logo'])->first()?->logo;

            return view('frontend.invoice.show', compact('order', 'company', 'theme_logo'));
        } catch (Exception $exception) {
            abort(404, 'Invoice not found.');
        }
    }

    public function download($order_serial_no)
    {
        try {
            $order = Order::with(['orderItems', 'user', 'branch'])->where('order_serial_no', $order_serial_no)->firstOrFail();

            $company = $this->companyService->list();
            $theme_logo = ThemeSetting::where(['key' => 'theme_logo'])->first()?->logo;

            $pdf = Pdf::loadView('pdf.invoice', compact('order', 'company', 'theme_logo'))
                ->setPaper('a4');

            return response()->stream(
                fn() => print ($pdf->output()),
                200,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="invoice_' . $order->order_serial_no . '.pdf"',
                ]
            );
        } catch (Exception $exception) {
            return response()->json(['status' => false, 'message' => 'Invoice not found.'], 404);
        }
    }
}
