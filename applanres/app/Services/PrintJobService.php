<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TableSession;
use App\Models\PrintJob;
use App\Models\BranchPrinter;
use App\Models\Branch;
use App\Models\Company;
use App\Events\PrintJobDispatched;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Dipokhalder\Settings\Facades\Settings;

class PrintJobService
{
    /**
     * Dispatch print jobs for an official Order (Invoice, KOT, etc.).
     */
    public function dispatchForOrder(Order $order, string $type = 'all'): array
    {
        $jobs = [];
        $branchId = $order->branch_id;

        // Fetch enabled printers for this branch
        $printers = BranchPrinter::where('branch_id', $branchId)->where('enabled', true)->get();
        if ($printers->isEmpty()) {
            Log::info("No enabled printers found for branch ID: {$branchId}. Printing skipped.");
            return [];
        }

        if ($type === 'invoice' || $type === 'all') {
            // Find invoice printers
            $invoicePrinters = $printers->where('printer_role', 'invoice');
            foreach ($invoicePrinters as $printer) {
                $payload = $this->buildInvoicePayload($order, $printer);
                $jobs[] = $this->createJob($order->id, $branchId, PrintJob::TYPE_INVOICE, 'invoice', $payload);
            }
        }

        if ($type === 'kot' || $type === 'all') {
            // Find KOT printers
            $kotPrinters = $printers->where('printer_role', 'kot');
            foreach ($kotPrinters as $printer) {
                $payload = $this->buildKotPayloadForOrder($order, $printer);
                if (!empty($payload['items'])) {
                    $jobs[] = $this->createJob($order->id, $branchId, PrintJob::TYPE_KOT, 'kot', $payload);
                }
            }
        }

        return $jobs;
    }

    /**
     * Dispatch KOT print jobs for an active TableSession (Incremental/New items only).
     */
    public function dispatchForTableSession(TableSession $session): array
    {
        $jobs = [];
        $branchId = $session->branch_id;

        // Fetch enabled KOT printers for this branch
        $printers = BranchPrinter::where('branch_id', $branchId)
            ->where('printer_role', 'kot')
            ->where('enabled', true)
            ->get();

        if ($printers->isEmpty()) {
            return [];
        }

        // Get companion order
        $order = Order::where('dining_table_id', $session->dining_table_id)
            ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
            ->whereHas('orderItems', function ($query) use ($session) {
                $query->where('table_session_id', $session->id);
            })
            ->latest()
            ->first();

        foreach ($printers as $printer) {
            $payload = $this->buildKotPayloadForTableSession($session, $order, $printer);
            if (!empty($payload['items'])) {
                $jobs[] = $this->createJob($order ? $order->id : null, $branchId, PrintJob::TYPE_KOT, 'kot', $payload);
            }
        }

        return $jobs;
    }

    /**
     * Helper to create the print job in DB and fire real-time WS event.
     */
    private function createJob(?int $orderId, int $branchId, string $type, string $role, array $payload): PrintJob
    {
        $printJob = PrintJob::create([
            'branch_id'    => $branchId,
            'order_id'     => $orderId,
            'type'         => $type,
            'printer_role' => $role,
            'payload'      => $payload,
            'status'       => PrintJob::STATUS_PENDING,
            'attempts'     => 0,
        ]);

        try {
            // Trigger instant WebSocket broadcast to the active Branch Print Agent
            broadcast(new PrintJobDispatched($printJob));
        } catch (\Exception $e) {
            Log::error("Failed to broadcast PrintJobDispatched event: " . $e->getMessage());
        }

        return $printJob;
    }

    /**
     * Build ESC/POS invoice payload.
     */
    private function buildInvoicePayload(Order $order, BranchPrinter $printer): array
    {
        $branch = Branch::find($order->branch_id);
        
        // Settings/company info
        $companyName = Settings::group('company')->get('company_name') ?: 'FoodScan Restaurant';
        $companyAddress = Settings::group('company')->get('company_address') ?: '';
        $companyPhone = Settings::group('company')->get('company_phone') ?: '';
        $companyEmail = Settings::group('company')->get('company_email') ?: '';

        // Format items
        $items = [];
        foreach ($order->orderItems as $item) {
            $variations = [];
            if ($item->item_variations) {
                $vars = json_decode($item->item_variations, true);
                if (is_array($vars)) {
                    foreach ($vars as $v) {
                        $variations[] = ($v['variation_name'] ?? '') . ': ' . ($v['name'] ?? '');
                    }
                }
            }

            $extras = [];
            if ($item->item_extras) {
                $exts = json_decode($item->item_extras, true);
                if (is_array($exts)) {
                    foreach ($exts as $e) {
                        $extras[] = $e['name'] ?? '';
                    }
                }
            }

            $items[] = [
                'id'            => $item->id,
                'name'          => $item->item?->name ?? 'Unknown Item',
                'quantity'      => (int) $item->quantity,
                'price'         => (float) $item->price,
                'total_price'   => (float) $item->total_price,
                'variations'    => $variations,
                'extras'        => $extras,
                'instruction'   => $item->instruction,
            ];
        }

        // Format payments
        $payments = [];
        if ($order->payments && $order->payments->isNotEmpty()) {
            foreach ($order->payments as $payment) {
                $payments[] = [
                    'method' => $this->getPaymentMethodName($payment->payment_method),
                    'amount' => (float) $payment->amount,
                ];
            }
        } else {
            $payments[] = [
                'method' => $this->getPaymentMethodName($order->pos_payment_method ?? 1),
                'amount' => (float) $order->total,
            ];
        }

        // Change return / payback
        $receivedAmount = (float) ($order->pos_received_amount ?? $order->total);
        $change = max(0, $receivedAmount - (float) $order->total);

        return [
            'printer' => [
                'name'    => $printer->printer_name,
                'type'    => $printer->printer_type,
                'ip'      => $printer->printer_ip,
                'port'    => (int) $printer->printer_port,
                'width'   => $printer->paper_width,
                'charset' => $printer->charset,
            ],
            'meta' => [
                'company_name'    => $companyName,
                'company_address' => $companyAddress,
                'company_phone'   => $companyPhone,
                'company_email'   => $companyEmail,
                'branch_name'     => $branch?->name ?? 'Main Branch',
                'branch_address'  => $branch?->address ?? '',
                'branch_phone'    => $branch?->phone ?? '',
            ],
            'order' => [
                'id'                 => $order->id,
                'order_serial_no'    => $order->order_serial_no,
                'token'              => $order->token,
                'order_type'         => $this->getOrderTypeName($order->order_type),
                'order_datetime'     => $order->order_datetime ? $order->order_datetime->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'customer_name'      => $order->customer_name ?? $order->user?->name ?? 'Guest',
                'dining_table'       => $order->diningTable?->name ?? null,
                'pos_payment_note'   => $order->pos_payment_note,
            ],
            'items' => $items,
            'totals' => [
                'subtotal'        => (float) $order->subtotal,
                'total_tax'       => (float) $order->total_tax,
                'cgst'            => (float) $order->cgst,
                'sgst'            => (float) $order->sgst,
                'delivery_charge' => (float) $order->delivery_charge,
                'extra_charge'    => (float) $order->extra_charge,
                'discount'        => (float) $order->discount,
                'round_off'       => (float) $order->round_off,
                'total'           => (float) $order->total,
                'received'        => $receivedAmount,
                'change'          => $change,
            ],
            'payments' => $payments,
        ];
    }

    /**
     * Build KOT payload for a standard Order (Incremental matching).
     */
    private function buildKotPayloadForOrder(Order $order, BranchPrinter $printer): array
    {
        // Fetch already printed item counts from successful KOT jobs
        $printedQuantities = $this->getPrintedQuantitiesForOrder($order->id);

        $itemsToPrint = [];
        foreach ($order->orderItems as $item) {
            $qtyPrinted = $printedQuantities[$item->id] ?? 0;
            $qtyToPrint = $item->quantity - $qtyPrinted;

            if ($qtyToPrint > 0) {
                $variations = [];
                if ($item->item_variations) {
                    $vars = json_decode($item->item_variations, true);
                    if (is_array($vars)) {
                        foreach ($vars as $v) {
                            $variations[] = ($v['variation_name'] ?? '') . ': ' . ($v['name'] ?? '');
                        }
                    }
                }

                $extras = [];
                if ($item->item_extras) {
                    $exts = json_decode($item->item_extras, true);
                    if (is_array($exts)) {
                        foreach ($exts as $e) {
                            $extras[] = $e['name'] ?? '';
                        }
                    }
                }

                $itemsToPrint[] = [
                    'id'          => $item->id,
                    'name'        => $item->item?->name ?? 'Unknown Item',
                    'quantity'    => $qtyToPrint,
                    'variations'  => $variations,
                    'extras'      => $extras,
                    'instruction' => $item->instruction,
                ];
            }
        }

        return [
            'printer' => [
                'name'    => $printer->printer_name,
                'type'    => $printer->printer_type,
                'ip'      => $printer->printer_ip,
                'port'    => (int) $printer->printer_port,
                'width'   => $printer->paper_width,
                'charset' => $printer->charset,
            ],
            'order' => [
                'id'              => $order->id,
                'order_serial_no' => $order->order_serial_no,
                'token'           => $order->token,
                'order_type'      => $this->getOrderTypeName($order->order_type),
                'order_datetime'  => $order->order_datetime ? $order->order_datetime->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'dining_table'    => $order->diningTable?->name ?? null,
                'pos_payment_note'=> $order->pos_payment_note,
            ],
            'items' => $itemsToPrint,
        ];
    }

    /**
     * Build KOT payload for an active running TableSession.
     */
    private function buildKotPayloadForTableSession(TableSession $session, ?Order $order, BranchPrinter $printer): array
    {
        $orderId = $order ? $order->id : null;
        $printedQuantities = $orderId ? $this->getPrintedQuantitiesForOrder($orderId) : [];

        $itemsToPrint = [];
        $sessionItems = $session->orderItems;

        foreach ($sessionItems as $item) {
            $qtyPrinted = $printedQuantities[$item->id] ?? 0;
            $qtyToPrint = $item->quantity - $qtyPrinted;

            if ($qtyToPrint > 0) {
                $variations = [];
                if ($item->item_variations) {
                    $vars = json_decode($item->item_variations, true);
                    if (is_array($vars)) {
                        foreach ($vars as $v) {
                            $variations[] = ($v['variation_name'] ?? '') . ': ' . ($v['name'] ?? '');
                        }
                    }
                }

                $extras = [];
                if ($item->item_extras) {
                    $exts = json_decode($item->item_extras, true);
                    if (is_array($exts)) {
                        foreach ($exts as $e) {
                            $extras[] = $e['name'] ?? '';
                        }
                    }
                }

                $itemsToPrint[] = [
                    'id'          => $item->id,
                    'name'        => $item->product?->name ?? 'Unknown Item',
                    'quantity'    => $qtyToPrint,
                    'variations'  => $variations,
                    'extras'      => $extras,
                    'instruction' => $item->instruction,
                ];
            }
        }

        return [
            'printer' => [
                'name'    => $printer->printer_name,
                'type'    => $printer->printer_type,
                'ip'      => $printer->printer_ip,
                'port'    => (int) $printer->printer_port,
                'width'   => $printer->paper_width,
                'charset' => $printer->charset,
            ],
            'order' => [
                'id'              => $orderId,
                'order_serial_no' => $order ? $order->order_serial_no : $session->session_code,
                'token'           => $order ? $order->token : substr($session->session_code, -4),
                'order_type'      => 'Dining Table',
                'order_datetime'  => $order ? $order->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'dining_table'    => $session->diningTable?->name ?? null,
                'pos_payment_note'=> $order ? $order->pos_payment_note : 'Running Table Session',
            ],
            'items' => $itemsToPrint,
        ];
    }

    /**
     * Compute already-printed quantities of items from historical successful KOT print jobs.
     */
    private function getPrintedQuantitiesForOrder(int $orderId): array
    {
        $successfulKots = PrintJob::where('order_id', $orderId)
            ->where('type', PrintJob::TYPE_KOT)
            ->whereIn('status', [PrintJob::STATUS_PRINTED, PrintJob::STATUS_PROCESSING])
            ->get();

        $printed = [];
        foreach ($successfulKots as $job) {
            $payload = $job->payload;
            if (isset($payload['items']) && is_array($payload['items'])) {
                foreach ($payload['items'] as $pItem) {
                    $itemId = $pItem['id'] ?? null;
                    if ($itemId) {
                        if (!isset($printed[$itemId])) {
                            $printed[$itemId] = 0;
                        }
                        $printed[$itemId] += (int) ($pItem['quantity'] ?? 0);
                    }
                }
            }
        }

        return $printed;
    }

    private function getPaymentMethodName($method): string
    {
        // POS payment methods
        $methods = [
            1 => 'Cash',
            2 => 'Card',
            3 => 'UPI',
            4 => 'Cheque',
            5 => 'Other',
        ];

        if (is_numeric($method)) {
            return $methods[(int) $method] ?? 'Other';
        }

        return is_string($method) ? ucfirst($method) : 'Other';
    }

    private function getOrderTypeName($type): string
    {
        $types = [
            1 => 'Dining Table',
            2 => 'Takeaway',
            3 => 'Delivery',
        ];

        return $types[(int) $type] ?? 'Dine-In';
    }
}
