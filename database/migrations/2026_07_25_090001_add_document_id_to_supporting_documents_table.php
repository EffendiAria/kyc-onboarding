<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1 of the documents-ledger migration: additive only. The legacy
     * disk/file_path/original_filename/mime_type/size columns stay in place
     * until the backfill is verified — see documents:backfill.
     */
    public function up(): void
    {
        Schema::table('supporting_documents', function (Blueprint $table) {
            $table->foreignId('document_id')->nullable()->after('onboarding_case_id')->constrained('documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('supporting_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_id');
        });
    }
};
