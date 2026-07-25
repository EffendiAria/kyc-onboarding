<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The authoritative ledger of every persistent file artefact the
     * platform holds — supporting-document uploads, generated appointment
     * letters, signed agreements, BizFile PDFs. document_type/source are
     * plain strings validated in DocumentIngestionService, not DB enums, so
     * a new artefact kind is an app-layer change, not a migration.
     * Domain tables (supporting_documents, signed_documents,
     * appointment_letters, company_profiles) reference a row here via
     * document_id and keep only their own workflow/business meaning.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->string('document_type');
            $table->string('source');
            $table->string('disk');
            $table->string('file_path');
            $table->string('original_filename')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
