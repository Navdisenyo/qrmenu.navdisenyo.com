<?php

namespace App\Services;

use App\Models\Order;
use App\Models\BranchPrinter;
use App\Services\CompanyService;
use Carbon\Carbon;

class KotReceiptService
{
    private CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    public function generate(int $orderId, ?int $batchIndex = null, ?int $width = null): string
    {
        $order = Order::with(['orderItems.orderItem', 'branch', 'diningTable', 'payments'])->findOrFail($orderId);

        // Batch grouping logic
        if ($batchIndex !== null) {
            $fallbackTimestamp = $order->order_datetime;
            $groups = [];
            foreach ($order->orderItems as $item) {
                if ($item->created_at) {
                    $key = $item->created_at->format('Y-m-d H:i');
                } else {
                    $key = $fallbackTimestamp
                        ? Carbon::parse($fallbackTimestamp)->format('Y-m-d H:i')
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

        // Determine paper width
        if ($width === null) {
            $printer = BranchPrinter::where('branch_id', $order->branch_id)
                ->where('printer_role', 'kot')
                ->where('enabled', true)
                ->first();
            if ($printer && $printer->paper_width) {
                $width = (strpos($printer->paper_width, '58') !== false) ? 32 : 42;
            } else {
                $width = 42;
            }
        } else {
            $width = ($width === 58) ? 32 : 42;
        }

        $orderType = $this->getOrderTypeName($order->order_type);

        $receipt = "{reset}\n";
        $receipt .= "Type: " . $orderType . "\n";
        $receipt .= str_repeat('-', $width) . "\n";

        if ($order->diningTable) {
            $receipt .= "Table No: " . $order->diningTable->name . "\n";
        }
        
        $dateStr = $order->order_datetime ? \App\Libraries\AppLibrary::date($order->order_datetime) : date('d-m-Y');
        $timeStr = $order->order_datetime ? \App\Libraries\AppLibrary::time($order->order_datetime) : date('h:i A');
        $receipt .= $dateStr . "\n";
        $receipt .= $timeStr . "\n";
        
        $receipt .= str_repeat('-', $width) . "\n";
        $receipt .= self::formatItemRow("Qty", "Item Description", "", $width) . "\n\n";

        foreach ($order->orderItems as $item) {
            $itemName = $item->orderItem?->name ?? 'Item';
            $itemTotal = \App\Libraries\AppLibrary::flatAmountFormat($item->total_price);
            
            $receipt .= self::formatItemRow($item->quantity, $itemName, $itemTotal, $width) . "\n";

            // Variations
            if ($item->item_variations) {
                $vars = json_decode($item->item_variations, true);
                if (is_array($vars)) {
                    foreach ($vars as $v) {
                        $receipt .= str_repeat(' ', 13) . ($v['variation_name'] ?? $v['name'] ?? '') . ": " . ($v['name'] ?? $v['value'] ?? '') . "\n";
                    }
                }
            }

            // Extras
            if ($item->item_extras) {
                $exts = json_decode($item->item_extras, true);
                if (is_array($exts)) {
                    foreach ($exts as $e) {
                        $receipt .= str_repeat(' ', 13) . "+ " . ($e['name'] ?? $e['value'] ?? '') . "\n";
                    }
                }
            }

            // Instruction
            if ($item->instruction) {
                $receipt .= str_repeat(' ', 13) . "Note: " . $item->instruction . "\n";
            }
        }

        $receipt .= str_repeat('-', $width) . "\n";
        
        $paymentMethod = 'Cash';
        if ($order->payments && $order->payments->isNotEmpty()) {
            $methods = [];
            foreach ($order->payments as $payment) {
                $methods[] = $this->getPaymentMethodName($payment->payment_method);
            }
            $paymentMethod = implode(', ', $methods);
        } else {
            $paymentMethod = $this->getPaymentMethodName($order->pos_payment_method ?? 1);
        }

        $receipt .= "Payment Type: " . $paymentMethod . "\n";
        $receipt .= "Total: " . \App\Libraries\AppLibrary::flatAmountFormat($order->total) . "\n";
        $receipt .= "{cut}\n";

        return $receipt;
    }

    public static function formatRow(string $left, string $right, int $width): string
    {
        $left = trim($left);
        $right = trim($right);
        $spaceLeft = $width - strlen($right);
        if ($spaceLeft <= 0) {
            return substr($left . ' ' . $right, 0, $width);
        }
        if (strlen($left) > $spaceLeft - 1) {
            $left = substr($left, 0, $spaceLeft - 2) . '..';
        }
        return str_pad($left, $spaceLeft, ' ') . $right;
    }

    public static function formatItemRow(string $qty, string $name, string $price, int $width): string
    {
        $qtyWidth = 5;
        $priceWidth = 10;
        $descWidth = $width - $qtyWidth - $priceWidth - 2;
        if ($descWidth <= 0) {
            $descWidth = 10;
        }

        $qtyStr = str_pad(trim($qty), $qtyWidth, ' ', STR_PAD_RIGHT);
        $priceStr = str_pad(trim($price), $priceWidth, ' ', STR_PAD_LEFT);
        
        $descLines = explode("\n", wordwrap(trim($name), $descWidth, "\n", true));
        $firstDesc = array_shift($descLines) ?? '';
        $firstDescStr = str_pad($firstDesc, $descWidth, ' ', STR_PAD_RIGHT);

        if ($price === "") {
            $out = $qtyStr . " " . trim($firstDescStr);
            foreach ($descLines as $line) {
                $out .= "\n" . str_repeat(' ', $qtyWidth + 1) . trim($line);
            }
        } else {
            $out = $qtyStr . " " . $firstDescStr . " " . $priceStr;
            foreach ($descLines as $line) {
                $out .= "\n" . str_repeat(' ', $qtyWidth + 1) . str_pad($line, $descWidth, ' ', STR_PAD_RIGHT) . str_repeat(' ', $priceWidth + 1);
            }
        }

        return $out;
    }

    private function getOrderTypeName($type): string
    {
        if ($type == \App\Enums\OrderType::DELIVERY) {
            return 'DELIVERY';
        } elseif ($type == \App\Enums\OrderType::TAKEAWAY) {
            return 'TAKEAWAY';
        } elseif ($type == \App\Enums\OrderType::POS) {
            return 'POS';
        }
        return 'DINE-IN';
    }

    private function getPaymentMethodName($method): string
    {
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
}
