<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_types', function (Blueprint $table) {
            if (!Schema::hasColumn('form_types', 'slug')) {
                $table->string('slug')->default('public')->after('name');
            }
        });

        DB::table('form_types')
            ->whereNull('slug')
            ->orWhere('slug', '')
            ->update(['slug' => 'public']);
    }

    public function down(): void
    {
        Schema::table('form_types', function (Blueprint $table) {
            if (Schema::hasColumn('form_types', 'slug')) {
                $table->dropColumn('slug');
            }
        });
    }
};
