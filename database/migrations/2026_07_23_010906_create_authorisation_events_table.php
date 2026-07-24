<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authorisation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->string('mechanism'); // singpass_ciba (stubbed for now)
            $table->string('auth_req_id')->nullable();
            $table->string('singpass_sub')->nullable();
            $table->timestamp('authorised_at')->nullable();
            $table->unsignedInteger('declaration_version')->nullable();
            $table->string('submission_hash')->nullable();
            $table->string('transaction_reference')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authorisation_events');
    }
};
