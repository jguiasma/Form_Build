<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('accounts', 'biometric_template')) {
            DB::statement('ALTER TABLE accounts MODIFY biometric_template LONGTEXT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('accounts', 'biometric_template')) {
            DB::statement('ALTER TABLE accounts MODIFY biometric_template JSON NULL');
        }
    }
};
