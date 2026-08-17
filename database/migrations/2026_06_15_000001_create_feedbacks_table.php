<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('whatsapp_number');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('branch_name')->nullable();
            $table->date('visit_date');
            
            // Ratings
            $table->unsignedTinyInteger('food_quality');
            $table->unsignedTinyInteger('staff_behaviour');
            $table->unsignedTinyInteger('ambiance_cleanliness');
            $table->unsignedTinyInteger('overall_experience');
            
            // Text fields
            $table->text('what_liked_most')->nullable();
            $table->text('suggestions')->nullable();
            
            // Selection choices
            $table->string('recommend');
            $table->string('visit_again');
            
            $table->text('additional_comments')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedbacks');
    }
};
