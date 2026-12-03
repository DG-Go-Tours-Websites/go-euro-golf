<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = 'Tailor-made Germany vacations for US travelers.';

    public function up(): void
    {
        // Go Germany data fix (from the platform history): not needed on a fresh install.
    }

    public function down(): void
    {
    }
};
