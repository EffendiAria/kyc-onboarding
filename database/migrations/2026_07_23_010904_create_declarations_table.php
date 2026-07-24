<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('declarations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->string('ubo_declaration')->nullable(); // all_disclosed|undisclosed_present|not_sure
            $table->json('ubo_details')->nullable();
            $table->string('pep_declaration')->nullable(); // none|pep_present|not_sure
            $table->json('pep_details')->nullable();
            $table->json('other_declarations')->nullable(); // {key: bool, ...} firm-approved declarations
            $table->unsignedInteger('version')->default(1);
            $table->boolean('flagged_for_review')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('declarations');
    }
};
