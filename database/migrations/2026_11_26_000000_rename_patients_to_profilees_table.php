<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Patients module is now the Profilees module. The table is renamed in place so
     * existing rows, audit foreign keys and soft deletes are preserved.
     */
    public function up(): void
    {
        Schema::rename('patients', 'profilees');
    }

    public function down(): void
    {
        Schema::rename('profilees', 'patients');
    }
};
