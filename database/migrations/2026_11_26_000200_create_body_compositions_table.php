<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public const SEGMENTS = ['left_arm', 'right_arm', 'trunk', 'left_leg', 'right_leg'];

    public function up(): void
    {
        Schema::create('body_compositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profilee_id')->constrained('profilees')->cascadeOnDelete();
            $table->date('measurement_date');

            // Basic information
            $table->unsignedTinyInteger('age')->default(0);
            $table->string('gender', 10);
            $table->decimal('height_cm', 5, 1);
            $table->decimal('height_inch', 5, 1);
            $table->decimal('weight_kg', 5, 1);
            $table->string('body_type', 10);

            // Body fat, lean mass, BMI
            $table->decimal('body_fat_percentage', 4, 1)->nullable();
            $table->decimal('fat_mass_kg', 5, 1)->nullable();
            $table->decimal('bmi', 4, 1)->nullable();
            $table->decimal('fat_free_mass_kg', 5, 1)->nullable();
            $table->decimal('lean_body_mass_kg', 5, 1)->nullable();
            $table->decimal('muscle_mass_kg', 5, 1)->nullable();
            $table->decimal('muscle_mass_percentage', 4, 1)->nullable();
            $table->decimal('ffmi', 4, 1)->nullable();
            $table->decimal('skeletal_muscle_mass_kg', 5, 1)->nullable();
            $table->unsignedTinyInteger('visceral_fat_score')->nullable();
            $table->decimal('bone_mass_kg', 3, 1)->nullable();

            // Water and cellular integrity
            $table->decimal('total_body_water_kg', 5, 1)->nullable();
            $table->decimal('total_body_water_percentage', 4, 1)->nullable();
            $table->decimal('extracellular_water_kg', 5, 1)->nullable();
            $table->decimal('intracellular_water_kg', 5, 1)->nullable();
            $table->decimal('ecw_icw_ratio', 4, 2)->nullable();
            $table->decimal('ecw_tbw_ratio', 5, 3)->nullable();
            $table->decimal('phase_angle', 4, 1)->nullable();

            // Energy and metabolism
            $table->unsignedSmallInteger('bmr_kcal')->nullable();
            $table->unsignedSmallInteger('bmr_katch_kcal')->nullable();
            $table->unsignedSmallInteger('tanita_bmr_kcal')->nullable();
            $table->unsignedSmallInteger('tanita_bmr_kj')->nullable();
            $table->unsignedSmallInteger('basal_metabolic_rate')->nullable();
            $table->unsignedTinyInteger('metabolic_age')->nullable();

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

        Schema::create('body_composition_segmentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('body_composition_id')->unique()->constrained('body_compositions')->cascadeOnDelete();
            $table->unsignedTinyInteger('physique_rating')->nullable();

            foreach (self::SEGMENTS as $segment) {
                $table->decimal("{$segment}_muscle_score", 8, 2)->nullable();
                $table->decimal("{$segment}_muscle_mass_kg", 8, 2)->nullable();
                $table->decimal("{$segment}_fat_score", 8, 2)->nullable();
                $table->decimal("{$segment}_fat_mass_kg", 8, 2)->nullable();
                // Stored for Tanita imports; not shown in the entry form.
                $table->decimal("{$segment}_fat_percent", 8, 2)->nullable();
                $table->decimal("{$segment}_fat_amount", 8, 2)->nullable();
                $table->decimal("{$segment}_free_fat_score", 8, 2)->nullable();
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_composition_segmentals');
        Schema::dropIfExists('body_compositions');
    }
};
