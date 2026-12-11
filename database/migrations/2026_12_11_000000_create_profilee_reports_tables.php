<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The clinician-authored report (draft until it is generated).
        Schema::create('profilee_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profilee_id')->constrained('profilees')->cascadeOnDelete();
            $table->string('report_type', 50)->default('Essential+');

            // draft | generated | failed
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('version')->default(1);
            $table->foreignId('parent_id')->nullable()->constrained('profilee_reports')->nullOnDelete();

            // The assessment records the report is built from (default: the latest of each).
            $table->foreignId('measurement_id')->nullable()->constrained('measurements')->nullOnDelete();
            $table->foreignId('body_composition_id')->nullable()->constrained('body_compositions')->nullOnDelete();

            // Custom reference ranges and, once generated, a frozen copy of the figures shown.
            $table->json('metadata')->nullable();

            $table->string('document_path')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users');
            $table->timestamp('locked_at')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['profilee_id', 'created_at']);
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('deleted_by')->references('id')->on('users');
        });

        // One "YOUR DATA" block per report section.
        Schema::create('profilee_report_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profilee_report_id')->constrained('profilee_reports')->cascadeOnDelete();
            $table->string('section', 50);
            $table->text('clinician_notes')->nullable();
            $table->text('recommendations')->nullable();
            $table->text('additional_commentary')->nullable();
            $table->timestamps();

            $table->unique(['profilee_report_id', 'section']);
        });

        // Section 13: ordered data summary rows.
        Schema::create('profilee_report_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profilee_report_id')->constrained('profilee_reports')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order');
            $table->text('summary_text');
            $table->timestamps();

            $table->index(['profilee_report_id', 'sort_order']);
        });

        // Each generation attempt (the existing API audit row) belongs to the report that triggered it.
        Schema::table('essential_reports', function (Blueprint $table) {
            $table->foreignId('profilee_report_id')->nullable()->after('profilee_id')
                ->constrained('profilee_reports')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('essential_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('profilee_report_id');
        });
        Schema::dropIfExists('profilee_report_summaries');
        Schema::dropIfExists('profilee_report_sections');
        Schema::dropIfExists('profilee_reports');
    }
};
