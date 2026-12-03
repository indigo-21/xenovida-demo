<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('essential_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profilee_id')->constrained('profilees')->cascadeOnDelete();

            // External reference: "<patient reference>/<measurement date>" (the provider returns no report id).
            $table->string('report_reference')->nullable();
            $table->string('report_type', 50)->default('Essential+');
            $table->string('patient_reference');
            $table->date('measurement_date')->nullable();

            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->json('warnings')->nullable();
            $table->json('errors')->nullable();
            $table->json('mapping_notes')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();

            // Copy of the PDF on the configured disk (the provider's signed link expires after 24 hours).
            $table->string('pdf_path')->nullable();

            // pending | success | failed
            $table->string('status', 20)->default('pending');
            $table->text('error_message')->nullable();

            $table->timestamp('generated_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['profilee_id', 'created_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('essential_reports');
    }
};
