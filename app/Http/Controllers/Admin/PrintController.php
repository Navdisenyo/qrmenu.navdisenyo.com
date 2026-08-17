<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ThemeSetting;
use App\Services\CompanyService;
use App\Services\InvoiceReceiptService;
use App\Services\KotReceiptService;
use Exception;

class PrintController extends Controller
{
    private CompanyService $companyService;
    private InvoiceReceiptService $invoiceReceiptService;
    private KotReceiptService $kotReceiptService;

    public function __construct(
        CompanyService $companyService,
        InvoiceReceiptService $invoiceReceiptService,
        KotReceiptService $kotReceiptService
    ) {
        $this->companyService = $companyService;
        $this->invoiceReceiptService = $invoiceReceiptService;
        $this->kotReceiptService = $kotReceiptService;
    }

    public function invoice($orderId)
    {
        try {
            $order = Order::with(['orderItems.orderItem', 'user', 'branch.media', 'transaction'])->findOrFail($orderId);
            $company = $this->companyService->list();
            $theme_logo = ThemeSetting::where(['key' => 'theme_logo'])->first()?->logo;

            foreach ($order->orderItems as $item) {
                $item->decoded_variations = json_decode($item->item_variations);
                $item->decoded_extras = json_decode($item->item_extras);
            }

            $order->kot_token_no = ($order->order_type == \App\Enums\OrderType::DELIVERY || $order->order_type == \App\Enums\OrderType::TAKEAWAY) ? Order::withTrashed()
                ->whereDate('order_datetime', \Carbon\Carbon::parse($order->order_datetime)->toDateString())
                ->whereIn('order_type', [\App\Enums\OrderType::DELIVERY, \App\Enums\OrderType::TAKEAWAY])
                ->where('id', '<=', $order->id)
                ->count() : null;

            return view('admin.print.invoice', compact('order', 'company', 'theme_logo'));
        } catch (Exception $e) {
            abort(404, 'Order not found.');
        }
    }

    public function kot($orderId)
    {
        try {
            $order = Order::with(['orderItems.orderItem', 'branch', 'diningTable'])->findOrFail($orderId);
            $company = $this->companyService->list();

            if (request()->has('batch')) {
                $batchIndex = (int)request('batch');
                $fallbackTimestamp = $order->order_datetime;
                $groups = [];
                foreach ($order->orderItems as $item) {
                    if ($item->created_at) {
                        $key = $item->created_at->format('Y-m-d H:i');
                    } else {
                        $key = $fallbackTimestamp
                            ? \Carbon\Carbon::parse($fallbackTimestamp)->format('Y-m-d H:i')
                            : 'unknown';
                    }
                    $groups[$key][] = $item;
                }
                ksort($groups);
                $groups = array_values($groups);
                if (isset($groups[$batchIndex])) {
                    $order->setRelation('orderItems', collect($groups[$batchIndex]));
                }
            }

            foreach ($order->orderItems as $item) {
                $item->decoded_variations = json_decode($item->item_variations);
                $item->decoded_extras = json_decode($item->item_extras);
            }

            $order->kot_token_no = ($order->order_type == \App\Enums\OrderType::DELIVERY || $order->order_type == \App\Enums\OrderType::TAKEAWAY) ? Order::withTrashed()
                ->whereDate('order_datetime', \Carbon\Carbon::parse($order->order_datetime)->toDateString())
                ->whereIn('order_type', [\App\Enums\OrderType::DELIVERY, \App\Enums\OrderType::TAKEAWAY])
                ->where('id', '<=', $order->id)
                ->count() : null;

            return view('admin.print.kot', compact('order', 'company'));
        } catch (Exception $e) {
            abort(404, 'Order not found.');
        }
    }

    public function rawbtInvoice($orderId)
    {
        try {
            $width = request()->has('width') ? (int)request('width') : null;
            $text = $this->invoiceReceiptService->generate($orderId, $width);
            return response($text, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
        } catch (Exception $e) {
            return response('Order not found.', 404);
        }
    }

    public function rawbtKot($orderId)
    {
        try {
            $batch = request()->has('batch') ? (int)request('batch') : null;
            $width = request()->has('width') ? (int)request('width') : null;
            $text = $this->kotReceiptService->generate($orderId, $batch, $width);
            return response($text, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
        } catch (Exception $e) {
            return response('Order not found.', 404);
        }
    }
}
