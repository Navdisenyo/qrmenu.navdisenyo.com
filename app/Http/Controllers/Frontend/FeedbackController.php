<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FeedbackController extends Controller
{
    /**
     * Store customer feedback.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'customer_name'        => ['required', 'string', 'max:255'],
            'whatsapp_number'      => ['required', 'string', 'max:50'],
            'branch_id'            => ['nullable', 'integer'],
            'branch_name'          => ['nullable', 'string', 'max:255'],
            'visit_date'           => ['required', 'date'],
            'food_quality'         => ['required', 'integer', 'between:1,5'],
            'staff_behaviour'      => ['required', 'integer', 'between:1,5'],
            'ambiance_cleanliness' => ['required', 'integer', 'between:1,5'],
            'overall_experience'   => ['required', 'integer', 'between:1,5'],
            'what_liked_most'      => ['nullable', 'string'],
            'suggestions'          => ['nullable', 'string'],
            'recommend'            => ['required', 'string', 'in:Yes,No,Maybe'],
            'visit_again'          => ['required', 'string', 'in:Definitely,Probably,Not Sure,No'],
            'additional_comments'  => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return new JsonResponse([
                'errors' => $validator->errors()
            ], 422);
        }

        $feedback = Feedback::create($validator->validated());

        return new JsonResponse([
            'message' => 'Thank you for your valuable feedback! ❤️',
            'feedback' => $feedback
        ], 201);
    }
}
