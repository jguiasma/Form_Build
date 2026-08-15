<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

class FormType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function validationRules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:255'],
            'slug'             => ['required', 'string', Rule::in(config('form_types.allowed_slugs', ['public']))], //Le slug du type de formulaire doit obligatoirement faire partie de la liste autorisée.Si la config n’existe pas, utilise seulement ['public'] par défaut.

            'description'      => ['nullable', 'string'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class, 'form_type_id');
    }
}
