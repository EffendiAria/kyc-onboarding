<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The operational/consent metadata of a MyInfo exchange — what was
     * requested, under which correlation id, and whether it succeeded.
     * The artefact actually received lives in documents (document_id);
     * this table proves how and under what authority it was received.
     * No access/refresh tokens or DPoP material are stored here.
     */
    public function up(): void
    {
        Schema::create('myinfo_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->string('request_id'); // the OIDC "state" param — this flow's existing correlation id
            $table->string('transaction_id')->nullable();
            $table->string('consent_reference')->nullable();
            $table->json('requested_attributes')->nullable();
            $table->string('status'); // completed|failed|pending — only 'completed' produced today
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('authorised_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('provider_response_code')->nullable();
            $table->string('error_code')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('myinfo_transactions');
    }
};
