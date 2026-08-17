<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchPrinter extends Model
{
    use HasFactory;

    protected $table = 'branch_printers';
    
    protected $fillable = [
        'branch_id', 
        'printer_name', 
        'printer_type', 
        'printer_role', 
        'printer_ip', 
        'printer_port', 
        'paper_width', 
        'charset'
    ];

    protected $casts = [
        'id' => 'integer',
        'branch_id' => 'integer',
        'printer_name' => 'string',
        'printer_type' => 'string',
        'printer_role' => 'string',
        'printer_ip' => 'string',
        'printer_port' => 'integer',
        'paper_width' => 'string',
        'charset' => 'string'
    ];
}
