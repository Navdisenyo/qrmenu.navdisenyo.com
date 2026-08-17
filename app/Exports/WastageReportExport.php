<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WastageReportExport implements FromQuery, WithHeadings, WithMapping
{
    protected $query;

    public function __construct($query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Date',
            'Branch',
            'Item Name',
            'Quantity',
            'Unit',
            'Reason',
            'Cost Amount',
            'Note',
            'Added By',
        ];
    }

    public function map($wastage): array
    {
        return [
            $wastage->created_at->format('Y-m-d H:i:s'),
            optional($wastage->branch)->name,
            optional($wastage->inventory)->name,
            $wastage->quantity,
            $wastage->unit,
            $wastage->reason,
            $wastage->cost_amount,
            $wastage->note,
            optional($wastage->createdBy)->name,
        ];
    }
}
