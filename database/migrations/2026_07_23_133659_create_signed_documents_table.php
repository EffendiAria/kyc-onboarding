<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Agreement Library: every finalised, signed document, regardless
     * of which template or business flow produced it. storage_disk is the
     * filing destination (local filesystem, NAS mount, or a cloud disk like
     * OneDrive/SharePoint) — a config choice, not something this table or
     * the e-signature module hardcodes.
     */
    public function up(): void
    {
        Schema::create('signed_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->foreignId('signature_request_id')->nullable()->constrained('signature_requests')->nullOnDelete();
            $table->string('document_type'); // e.g. appointment_letter
            $table->string('template_name')->nullable();
            $table->string('storage_disk');
            $table->string('file_path');
            $table->string('signer_name')->nullable();
            $table->string('signer_partial_uinfin')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signed_documents');
    }
};
