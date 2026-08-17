<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ThemeSetting;
use App\Services\CompanyService;
use Exception;

class PrintController extends Controller
{
    private CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    public function invoice($id)
    {
        try {
            $order = Order::with(['orderItems', 'user', 'branch', 'transaction', 'payments'])
                ->where('id', $id)
                ->orWhere('order_serial_no', $id)
                ->firstOrFail();

            $company = $this->companyService->list();
            $theme_logo = ThemeSetting::where(['key' => 'theme_logo'])->first()?->logo;

            return view('frontend.print.invoice', compact('order', 'company', 'theme_logo'));
        } catch (Exception $exception) {
            abort(404, 'Order not found.');
        }
    }

    public function kot($id)
    {
        try {
            $order = Order::with(['orderItems.orderItem', 'user', 'branch', 'diningTable'])
                ->where('id', $id)
                ->orWhere('order_serial_no', $id)
                ->firstOrFail();

            $company = $this->companyService->list();

            return view('frontend.print.kot', compact('order', 'company'));
        } catch (Exception $exception) {
            abort(404, 'Order not found.');
        }
    }
}
