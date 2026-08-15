<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricAttemptLog extends Model
{
    protected $fillable = [
        'account_id',
        'form_id',
        'ip_address',
        'user_agent', //information about the browser/device that made the biometric request.
        'status',
        'reason',
        'distance',
    ];

    protected $casts = [
        'distance' => 'float',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
