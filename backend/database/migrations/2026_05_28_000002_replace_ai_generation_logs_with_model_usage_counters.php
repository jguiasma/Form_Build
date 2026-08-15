<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_model_configs', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_tokens_used')->default(0)->after('monthly_token_budget');
            $table->string('token_usage_month', 7)->nullable()->after('monthly_tokens_used');
        });

        Schema::dropIfExists('ai_generation_logs');
    }

    public function down(): void
    {
        Schema::table('ai_model_configs', function (Blueprint $table) {
            $table->dropColumn(['monthly_tokens_used', 'token_usage_month']);
        });
    }
};
