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
        Schema::table('supporting_documents', function (Blueprint $table) {
            // Filing destination, recorded per-row like signed_documents.storage_disk —
            // uploads always went through the default disk implicitly before this;
            // now DocumentIngestionService names it explicitly (config('filesystems.disks.supporting_documents')).
            $table->string('disk')->nullable()->after('file_path');
            $table->string('mime_type')->nullable()->after('original_filename');
            $table->unsignedBigInteger('size')->nullable()->after('mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supporting_documents', function (Blueprint $table) {
            $table->dropColumn(['disk', 'mime_type', 'size']);
        });
    }
};
