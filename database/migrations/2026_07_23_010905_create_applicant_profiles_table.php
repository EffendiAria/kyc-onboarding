<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->unique()->constrained('onboarding_cases')->cascadeOnDelete();
            $table->string('full_name');
            $table->text('id_number')->nullable(); // encrypted cast
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->string('capacity')->nullable(); // director|company_secretary|employee|external_professional|other
            $table->string('relationship_to_company')->nullable();
            $table->string('authentication_source')->nullable(); // singpass|myinfo_business
            $table->foreignId('linked_party_id')->nullable()->constrained('company_parties')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_profiles');
    }
};
