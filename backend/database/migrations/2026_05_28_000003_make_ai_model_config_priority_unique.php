<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_model_configs')
            ->orderBy('priority')
            ->orderBy('id')
            ->get(['id'])
            ->values()
            ->each(function ($config, int $index) {
                DB::table('ai_model_configs')
                    ->where('id', $config->id)
                    ->update(['priority' => $index + 1]);
            });

        Schema::table('ai_model_configs', function (Blueprint $table) {
            $table->unique('priority');
        });
    }

    public function down(): void
    {
        Schema::table('ai_model_configs', function (Blueprint $table) {
            $table->dropUnique(['priority']);
        });
    }
};
