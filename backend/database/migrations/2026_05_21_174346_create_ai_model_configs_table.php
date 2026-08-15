<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('ai_model_configs', function (Blueprint $table) {
    $table->id();
    $table->string('provider'); // openai, gemini, anthropic ,  github_models
    $table->string('model_name'); // example: gpt-4.1-mini
    $table->text('api_key'); // encrypted by model cast
    $table->unsignedInteger('priority')->default(1);
    $table->boolean('is_active')->default(true);
    $table->decimal('temperature', 3, 2)->default(0.30);
    $table->unsignedInteger('max_tokens')->default(4000);
    $table->text('last_error')->nullable();
    $table->timestamp('last_success_at')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_model_configs');
    }
};
