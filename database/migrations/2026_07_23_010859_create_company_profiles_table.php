<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->unique()->constrained('onboarding_cases')->cascadeOnDelete();
            $table->string('source'); // myinfo|bizfile|manual
            $table->json('data')->nullable(); // normalised business profile fields
            $table->json('field_sources')->nullable(); // field key => myinfo_business|bizfile_upload|customer_entered|staff_corrected
            $table->json('discrepancies')->nullable(); // field key => {original, corrected, corrected_by, corrected_at}
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_profiles');
    }
};
