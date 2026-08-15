<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_model_configs', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_token_budget')->nullable()->after('max_tokens');
        });
    }

    public function down(): void
    {
        Schema::table('ai_model_configs', function (Blueprint $table) {
            $table->dropColumn('monthly_token_budget');
        });
    }
};
