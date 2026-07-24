<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->foreignId('kyc_question_id')->constrained('kyc_questions')->cascadeOnDelete();
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['onboarding_case_id', 'kyc_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_answers');
    }
};
