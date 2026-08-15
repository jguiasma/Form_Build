<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Account extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'role_id',
        'biometric_template',
        'biometric_enabled',
        'failed_biometric_attempts',
        'biometric_blocked_until',
    ];

    protected $casts = [
        'biometric_template' => 'encrypted:json',
        'biometric_enabled' => 'boolean',
        'biometric_blocked_until' => 'datetime',
    ];

    protected $appends = [
        'specialty',
        'avatar',
    ];

    public static function validationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'unique:accounts,email', 'max:254'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'role_id' => ['required', 'exists:roles,id'],
            'biometric_template' => ['nullable', 'array'],
            'biometric_enabled' => ['sometimes', 'boolean'],
            'failed_biometric_attempts' => ['nullable', 'integer', 'min:0'],
            'biometric_blocked_until' => ['nullable', 'date'],
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class, 'created_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(FormResponse::class);
    }

    public function isAdmin(): bool
    {
        return $this->role && $this->role->type === 'admin';
    }

    public function hasBiometricTemplate(): bool
    {
        return $this->biometric_enabled && !empty($this->biometric_template);
    }

    protected function specialty(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->profile?->specialty,
        );
    }

    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->profile?->avatar,
        );
    }
}
