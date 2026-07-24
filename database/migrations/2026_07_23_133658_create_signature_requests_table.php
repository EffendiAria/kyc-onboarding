<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signature_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->string('workflow');
            $table->string('step_id');
            $table->string('provider')->default('singpass_sign');
            $table->string('request_id')->unique();
            $table->string('unsigned_document_path');
            $table->string('status')->default('pending'); // pending|signed|cancelled|expired
            $table->string('signer_name')->nullable();
            $table->string('signer_partial_uinfin')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signature_requests');
    }
};
