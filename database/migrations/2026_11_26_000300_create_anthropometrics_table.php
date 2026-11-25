<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anthropometrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profilee_id')->constrained('profilees')->cascadeOnDelete();
            $table->date('measurement_date');
            $table->boolean('electrical_implant')->default(false);
            $table->boolean('exercised_this_morning')->default(false);

            $table->decimal('height_cm', 6, 2)->nullable();
            $table->string('height_ft_in', 20)->nullable();
            $table->decimal('waist_circumference', 6, 2)->nullable();
            $table->decimal('hip_circumference', 6, 2)->nullable();
            $table->decimal('waist_to_hip_ratio', 5, 3)->nullable();
            $table->text('type_of_exercise')->nullable();
            $table->text('body_analyser_comments')->nullable();

            $table->integer('systolic_bp')->nullable();
            $table->integer('diastolic_bp')->nullable();
            $table->integer('heart_rate')->nullable();
            $table->decimal('mean_arterial_pressure', 6, 2)->nullable();
            $table->text('blood_pressure_comments')->nullable();
            $table->boolean('bp_alert_triggered')->default(false);
            $table->boolean('patient_advised')->default(false);

            $table->decimal('hba1c_mmol', 6, 2)->nullable();
            $table->decimal('hba1c_percent', 5, 2)->nullable();
            $table->decimal('cholesterol', 6, 2)->nullable();
            $table->decimal('hdl', 6, 2)->nullable();
            $table->decimal('chol_hdl_ratio', 5, 2)->nullable();
            $table->decimal('triglycerides', 6, 2)->nullable();
            $table->decimal('ldl', 6, 2)->nullable();
            $table->decimal('ldl_hdl_ratio', 5, 2)->nullable();
            $table->text('cardiac_risk_assessment')->nullable();
            $table->string('clinical_measures_taken_by')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['profilee_id', 'measurement_date']);
            $table->foreign('created_by')->references('id')->on('users');
            $table->foreign('updated_by')->references('id')->on('users');
            $table->foreign('deleted_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anthropometrics');
    }
};
