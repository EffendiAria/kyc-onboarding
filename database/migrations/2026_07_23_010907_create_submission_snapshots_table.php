<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('onboarding_case_id')->constrained('onboarding_cases')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->json('snapshot'); // full frozen dump of the case at authorisation time
            $table->string('hash'); // sha256 of the snapshot
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_snapshots');
    }
};
