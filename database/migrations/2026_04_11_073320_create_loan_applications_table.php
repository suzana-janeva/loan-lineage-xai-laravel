<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_applications', function (Blueprint $table) {
            $table->id();
            $table->string('applicant_name');
            $table->unsignedTinyInteger('age');
            $table->decimal('income', 12, 2);
            $table->decimal('loan_amount', 12, 2);
            $table->unsignedSmallInteger('credit_score');
            $table->unsignedTinyInteger('employment_status');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_applications');
    }
};
