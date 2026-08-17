<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    use HasFactory;

    protected $table = 'feedbacks';

    protected $fillable = [
        'customer_name',
        'whatsapp_number',
        'branch_id',
        'branch_name',
        'visit_date',
        'food_quality',
        'staff_behaviour',
        'ambiance_cleanliness',
        'overall_experience',
        'what_liked_most',
        'suggestions',
        'recommend',
        'visit_again',
        'additional_comments'
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'visit_date' => 'date',
        'food_quality' => 'integer',
        'staff_behaviour' => 'integer',
        'ambiance_cleanliness' => 'integer',
        'overall_experience' => 'integer',
    ];
}
