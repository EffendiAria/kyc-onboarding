<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onboarding_cases', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->string('resume_token')->unique();
            $table->string('status')->default('draft'); // draft|submitted|under_review|approved|rejected|appointed
            $table->string('current_step')->default('landing');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_cases');
    }
};
