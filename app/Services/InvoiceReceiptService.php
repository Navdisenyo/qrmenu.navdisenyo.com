<?php

namespace App\Services;

use App\Models\Order;
use App\Models\BranchPrinter;
use App\Services\CompanyService;
use Carbon\Carbon;

class InvoiceReceiptService
{
    private CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    public function generate(int $orderId, ?int $width = null): string
    {
        $order = Order::with(['orderItems.orderItem', 'user', 'branch', 'transaction', 'diningTable', 'payments'])->findOrFail($orderId);
        
        // Determine paper width
        if ($width === null) {
            $printer = BranchPrinter::where('branch_id', $order->branch_id)
                ->where('printer_role', 'invoice')
                ->where('enabled', true)
                ->first();
            if ($printer && $printer->paper_width) {
                $width = (strpos($printer->paper_width, '58') !== false) ? 32 : 42;
            } else {
                $width = 42; // Default to 80mm (42 chars)
            }
        } else {
            $width = ($width === 58) ? 32 : 42;
        }

        $company = $this->companyService->list();
        $branch = $order->branch;
        $companyName = $branch ? $branch->name : ($company['company_name'] ?? 'FoodScan');
        $companyAddress = $branch ? $branch->address : ($company['company_address'] ?? '');
        $companyPhone = $branch ? $branch->phone : ($company['company_phone'] ?? '');

        $receipt = "{reset}\n";
        $receipt .= "{center}{bold}" . strtoupper($companyName) . "{/bold}{/center}\n";
        if ($companyAddress) {
            $receipt .= "{center}" . $companyAddress . "{/center}\n";
        }
        if ($companyPhone) {
            $receipt .= "{center}Tel: " . $companyPhone . "{/center}\n";
        }
        $receipt .= "\n";

        // Invoice header info
        $orderDetail = "Order #" . $order->order_serial_no;
        $token = $order->token ?? $order->kot_token_no;
        if ($token) {
            $orderDetail .= " | Token No: " . $token;
        }
        $orderTypeName = $this->getOrderTypeName($order->order_type);
        
        $receipt .= self::formatRow($orderDetail, $orderTypeName, $width) . "\n";

        $dateStr = $order->order_datetime ? \App\Libraries\AppLibrary::date($order->order_datetime) : date('d-m-Y');
        $timeStr = $order->order_datetime ? \App\Libraries\AppLibrary::time($order->order_datetime) : date('h:i A');
        $receipt .= self::formatRow($dateStr, $timeStr, $width) . "\n";

        // Table Header
        $receipt .= self::formatItemRow("Qty", "Item Description", "Price", $width) . "\n";

        foreach ($order->orderItems as $item) {
            $itemName = $item->orderItem?->name ?? 'Item';
            $itemTotal = \App\Libraries\AppLibrary::currencyAmountFormat($item->total_price);
            
            $receipt .= self::formatItemRow($item->quantity, $itemName, $itemTotal, $width) . "\n";

            // Variations
            if ($item->item_variations) {
                $vars = json_decode($item->item_variations, true);
                if (is_array($vars)) {
                    foreach ($vars as $v) {
                        $receipt .= str_repeat(' ', 8) . ($v['variation_name'] ?? $v['name'] ?? '') . ": " . ($v['name'] ?? $v['value'] ?? '') . "\n";
                    }
                }
            }

            // Extras
            if ($item->item_extras) {
                $exts = json_decode($item->item_extras, true);
                if (is_array($exts)) {
                    foreach ($exts as $e) {
                        $receipt .= str_repeat(' ', 8) . "+ " . ($e['name'] ?? $e['value'] ?? '') . "\n";
                    }
                }
            }

            // Instruction
            if ($item->instruction) {
                $receipt .= str_repeat(' ', 8) . "Note: " . $item->instruction . "\n";
            }
        }

        // Totals
        $receipt .= "\n";
        $receipt .= self::formatTotalRow("SUBTOTAL:", \App\Libraries\AppLibrary::currencyAmountFormat($order->subtotal), $width) . "\n";
        if ($order->discount > 0) {
            $receipt .= self::formatTotalRow("DISCOUNT:", "-" . \App\Libraries\AppLibrary::currencyAmountFormat($order->discount), $width) . "\n";
        }
        if ($order->total_tax > 0) {
            $receipt .= self::formatTotalRow("TOTAL TAX:", \App\Libraries\AppLibrary::currencyAmountFormat($order->total_tax), $width) . "\n";
        }
        if ($order->delivery_charge > 0) {
            $receipt .= self::formatTotalRow("DELIVERY CHARGE:", \App\Libraries\AppLibrary::currencyAmountFormat($order->delivery_charge), $width) . "\n";
        }
        if ($order->extra_charge > 0) {
            $receipt .= self::formatTotalRow("EXTRA CHARGE:", \App\Libraries\AppLibrary::currencyAmountFormat($order->extra_charge), $width) . "\n";
        }
        if ($order->round_off != 0) {
            $receipt .= self::formatTotalRow("ROUND-OFF:", \App\Libraries\AppLibrary::currencyAmountFormat($order->round_off), $width) . "\n";
        }
        
        $receipt .= "{bold}" . self::formatTotalRow("TOTAL:", \App\Libraries\AppLibrary::currencyAmountFormat($order->total), $width) . "{/bold}\n";

        // Footer details
        $receipt .= str_repeat('-', $width) . "\n";
        $receipt .= "Order Type: " . $orderTypeName . "\n";
        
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
        $receipt .= str_repeat('-', $width) . "\n";
        $receipt .= str_repeat('-', $width) . "\n";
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

        $out = $qtyStr . " " . $firstDescStr . " " . $priceStr;

        foreach ($descLines as $line) {
            $out .= "\n" . str_repeat(' ', $qtyWidth + 1) . str_pad($line, $descWidth, ' ', STR_PAD_RIGHT) . str_repeat(' ', $priceWidth + 1);
        }

        return $out;
    }

    public static function formatTotalRow(string $label, string $amount, int $width): string
    {
        $label = trim($label);
        $amount = trim($amount);
        $totalWidth = 28;
        if ($width < $totalWidth) {
            $totalWidth = $width;
        }
        $spaceLeft = $totalWidth - strlen($amount);
        if ($spaceLeft <= 0) {
            $spaceLeft = 1;
        }
        $row = str_pad($label, $spaceLeft, ' ', STR_PAD_RIGHT) . $amount;
        $leftPadding = $width - strlen($row);
        if ($leftPadding > 0) {
            return str_repeat(' ', $leftPadding) . $row;
        }
        return $row;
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
