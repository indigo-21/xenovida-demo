<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Anthropometrics is now Measurement and is captured before Body Composition, so it
     * also owns weight. The table is renamed in place to keep existing rows and audit keys.
     */
    public function up(): void
    {
        Schema::rename('anthropometrics', 'measurements');

        Schema::table('measurements', function (Blueprint $table) {
            $table->decimal('weight_kg', 5, 1)->nullable()->after('height_ft_in');
        });

        // Records saved under the old order have no weight: reuse the profilee's latest Body Composition weight.
        DB::statement('
            UPDATE measurements
            SET weight_kg = (
                SELECT bc.weight_kg FROM body_compositions bc
                WHERE bc.profilee_id = measurements.profilee_id AND bc.deleted_at IS NULL
                ORDER BY bc.measurement_date DESC, bc.id DESC
                LIMIT 1
            )
            WHERE weight_kg IS NULL
        ');
    }

    public function down(): void
    {
        Schema::table('measurements', function (Blueprint $table) {
            $table->dropColumn('weight_kg');
        });

        Schema::rename('measurements', 'anthropometrics');
    }
};
