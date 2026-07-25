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
        Schema::table('company_profiles', function (Blueprint $table) {
            // Document-level provenance for sources acquired from a specific
            // evidence document (BizFile) rather than a live API call
            // (MyInfo) — null for sources that have no such document.
            $table->string('source_document_id')->nullable()->after('source');
            $table->date('source_document_date')->nullable()->after('source_document_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn(['source_document_id', 'source_document_date']);
        });
    }
};
