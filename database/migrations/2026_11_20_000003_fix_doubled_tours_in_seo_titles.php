<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** "Coach Tours Tours of Germany" -> "Coach Tours of Germany" (only the exact doubled wording is touched). */
    public function up(): void
    {
        // Go Germany data fix (from the platform history): not needed on a fresh install.
    }

    public function down(): void {}
};
