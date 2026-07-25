<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Temporary name: the legacy string source_document_id ('DOC-'.id)
     * column stays alongside this until Phase 2, which drops the legacy
     * column and renames this one to source_document_id.
     */
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->foreignId('document_id')->nullable()->after('source_document_id')->constrained('documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_id');
        });
    }
};
