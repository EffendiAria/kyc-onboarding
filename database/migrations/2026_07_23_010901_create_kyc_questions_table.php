<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_questions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('label');
            $table->text('help_text')->nullable();
            $table->string('input_type'); // radio|select|text|textarea
            $table->json('options')->nullable(); // for radio/select
            $table->unsignedInteger('order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_questions');
    }
};
