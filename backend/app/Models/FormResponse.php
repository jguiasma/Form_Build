<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_id',
        'form_version_id',
        'account_id',
        'status',
        'started_at',
        'submitted_at',
        'biometric_verified_at',
        'biometric_match_distance',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'biometric_verified_at' => 'datetime',
        'biometric_match_distance' => 'float',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(FormAnswer::class, 'response_id');
    }

    public function isBiometricallyVerified(): bool
    {
        return !is_null($this->biometric_verified_at);
    }
}