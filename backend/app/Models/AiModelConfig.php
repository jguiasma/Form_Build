<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiModelConfig extends Model
{
    protected $fillable = [
        'provider',
        'model_name',
        'api_key',
        'priority',
        'is_active',
        'temperature',
        'max_tokens',
        'monthly_token_budget',
        'monthly_tokens_used',
        'token_usage_month',
        'last_error',
        'last_success_at',
    ];

    protected $casts = [
        'api_key' => 'encrypted',
        'is_active' => 'boolean',
        'temperature' => 'float',
        'monthly_token_budget' => 'integer',
        'monthly_tokens_used' => 'integer',
        'last_success_at' => 'datetime',
    ];
}
