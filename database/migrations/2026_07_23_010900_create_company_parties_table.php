<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
            $table->string('role_type'); // director|secretary|shareholder|ubo_candidate|authorised_representative
            $table->string('name');
            $table->string('id_type')->nullable(); // NRIC|FIN|UEN|Passport
            $table->string('id_number')->nullable();
            $table->string('party_kind')->default('individual'); // individual|entity
            $table->string('nationality')->nullable();
            $table->decimal('effective_interest', 5, 2)->nullable(); // percentage, shareholders only
            $table->boolean('is_ubo')->default(false);
            $table->string('source')->default('customer_entered');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_parties');
    }
};
