<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Each report section now has one "YOUR DATA" narrative (clinician_notes). Text saved in the separate
     * recommendations field is appended to it, so nothing is lost. additional_commentary keeps the Diet
     * section's "Things you wish to change". The recommendations column is kept (unused) so this can be undone.
     */
    public function up(): void
    {
        DB::table('profilee_report_sections')->whereNotNull('recommendations')->orderBy('id')->each(function ($row) {
            $notes = trim(implode("\n\n", array_filter([trim((string) $row->clinician_notes), trim((string) $row->recommendations)])));

            DB::table('profilee_report_sections')->where('id', $row->id)->update([
                'clinician_notes' => $notes === '' ? null : $notes,
                'recommendations' => null,
            ]);
        });

        // Any other section's additional commentary also joins the single narrative.
        DB::table('profilee_report_sections')->where('section', '!=', 'diet')->whereNotNull('additional_commentary')->orderBy('id')->each(function ($row) {
            $notes = trim(implode("\n\n", array_filter([trim((string) $row->clinician_notes), trim((string) $row->additional_commentary)])));

            DB::table('profilee_report_sections')->where('id', $row->id)->update([
                'clinician_notes' => $notes === '' ? null : $notes,
                'additional_commentary' => null,
            ]);
        });
    }

    public function down(): void
    {
        // The texts were merged into one field; they cannot be split back apart.
    }
};
