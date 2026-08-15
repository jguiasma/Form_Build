<?php

namespace App\Services;

use App\Models\FormField;

class ValidationRuleGenerator
{
    /**
     * Génère la clé utilisée dans la request pour ce champ.
     *
     * Exemple:
     * field id = 5
     * clé request = fields.5
     *
     * Donc Laravel va valider:
     * $request['fields'][5]
     */
    private function requestKey(FormField $field): string
    {
        return 'fields.' . $field->id;
    }

    /**
     * Ajoute les règles communes aux champs texte:
     * - longueur minimum
     * - longueur maximum
     * - regex/pattern
     */
    private function addStringRules(array $rules, array $validationRules): array
    {
        // Si l'admin a configuré min_length, on ajoute min:X
        if (!empty($validationRules['min_length'])) {
            $rules[] = 'min:' . $validationRules['min_length'];
        }

        // Si l'admin a configuré max_length, on ajoute max:X
        if (!empty($validationRules['max_length'])) {
            $rules[] = 'max:' . $validationRules['max_length'];
        }

        // Si l'admin a configuré un pattern regex, on ajoute regex:...
        if (!empty($validationRules['pattern'])) {
            // On échappe le caractère ~ pour ne pas casser le regex Laravel
            $pattern = str_replace('~', '\~', $validationRules['pattern']);

            $rules[] = 'regex:~' . $pattern . '~';
        }

        return $rules;
    }

    private function addForbiddenWordsRule(array $rules, array $validationRules): array
    {
        if (!empty($validationRules['forbidden_words']) && is_array($validationRules['forbidden_words'])) {
            $forbiddenWords = array_values(array_filter($validationRules['forbidden_words']));

            $rules[] = function ($attribute, $value, $fail) use ($forbiddenWords) {
                if ($value === null || $value === '') {
                    return;
                }

                $lowerValue = mb_strtolower((string) $value);

                foreach ($forbiddenWords as $word) {
                    $lowerWord = mb_strtolower((string) $word);

                    if ($lowerWord !== '' && str_contains($lowerValue, $lowerWord)) {
                        $fail("The {$attribute} field contains a forbidden word.");
                        return;
                    }
                }
            };
        }

        return $rules;
    }

    private function addPhoneCountryRule(array $rules, array $validationRules): array
    {
        $formats = [
            'TN' => '/^(?:\+216)?[24579]\d{7}$/',
            'FR' => '/^(?:(?:\+33|0)[1-9])(?:[\s.-]?\d{2}){4}$/',
            'US' => '/^(?:\+1)?[\s.-]?\(?[2-9]\d{2}\)?[\s.-]?[2-9]\d{2}[\s.-]?\d{4}$/',
        ];

        $format = $validationRules['phone_country_format'] ?? null;

        if ($format && isset($formats[$format])) {
            $pattern = $formats[$format];

            $rules[] = function ($attribute, $value, $fail) use ($pattern) {
                if ($value === null || $value === '') {
                    return;
                }

                $stringValue = (string) $value;
                $normalizedPhone = preg_replace('/[\s().-]/', '', $stringValue);

                if (!preg_match($pattern, $stringValue) && !preg_match($pattern, $normalizedPhone ?? '')) {
                    $fail("The {$attribute} field must be a valid phone number for the selected country.");
                }
            };
        }

        return $rules;
    }

    /**
     * Génère les règles Laravel pour un seul champ.
     *
     * Exemple:
     * field type = text
     * required = true
     * validation_rules = ["min_length" => 3]
     *
     * Résultat:
     * ['required', 'string', 'min:3']
     */
    private function isEmptyValue($value): bool
    {
        return $value === null
            || $value === ''
            || (is_array($value) && count($value) === 0);
    }

    private function normalizeValue($value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    private function conditionMatches(array $rule, array $fields): bool
    {
        if (empty($rule['enabled']) || empty($rule['source_field_id'])) {
            return false;
        }

        $sourceFieldId = $rule['source_field_id'];
        $sourceValue = $fields[$sourceFieldId] ?? $fields[(string) $sourceFieldId] ?? null;
        $expectedValue = $rule['value'] ?? null;
        $operator = $rule['operator'] ?? 'equals';

        if ($operator === 'is_empty') {
            return $this->isEmptyValue($sourceValue);
        }

        if ($operator === 'is_not_empty') {
            return !$this->isEmptyValue($sourceValue);
        }

        if ($operator === 'greater_than') {
            return is_numeric($sourceValue) && is_numeric($expectedValue)
                && (float) $sourceValue > (float) $expectedValue;
        }

        if ($operator === 'less_than') {
            return is_numeric($sourceValue) && is_numeric($expectedValue)
                && (float) $sourceValue < (float) $expectedValue;
        }

        $expected = $this->normalizeValue($expectedValue);

        if (is_array($sourceValue)) {
            $values = array_map(fn ($item) => $this->normalizeValue($item), $sourceValue);

            return match ($operator) {
                'equals' => in_array($expected, $values, true),
                'not_equals' => !in_array($expected, $values, true),
                'contains' => collect($values)->contains(fn ($item) => str_contains($item, $expected)),
                default => false,
            };
        }

        $source = $this->normalizeValue($sourceValue);

        return match ($operator) {
            'equals' => $source === $expected,
            'not_equals' => $source !== $expected,
            'contains' => str_contains($source, $expected),
            default => false,
        };
    }

    private function isConditionallyRequired(FormField $field): bool
    {
        $rule = $field->validation_rules['conditional_validation'] ?? null;

        if (!$rule || ($rule['action'] ?? null) !== 'required') {
            return false;
        }

        return $this->conditionMatches($rule, request()->input('fields', []));
    }

    public function generateRules(FormField $field): array
    {
        $rules = [];

        // Règles configurées par l'admin dans le form builder
        $vr = $field->validation_rules ?? [];

        if ($field->is_required || $this->isConditionallyRequired($field)) {
            $rules[] = 'required';
        } else {
            // Sinon il peut être vide
            $rules[] = 'nullable';
        }

        // On choisit les règles selon le type du champ
        switch ($field->type) {
            case 'email':
                // Doit être une string et un email valide
                $rules[] = 'string';
                $rules[] = 'email:rfc,dns';

                if (!empty($vr['allowed_domains']) && is_array($vr['allowed_domains'])) {
                    $allowedDomains = array_map(
                        fn ($domain) => strtolower(ltrim((string) $domain, '@')),
                        array_filter($vr['allowed_domains'])
                    );

                    $rules[] = function ($attribute, $value, $fail) use ($allowedDomains) {
                        if ($value === null || $value === '') {
                            return;
                        }

                        $emailDomain = strtolower((string) substr(strrchr((string) $value, '@') ?: '', 1));

                        if (!$emailDomain || !in_array($emailDomain, $allowedDomains, true)) {
                            $fail("The {$attribute} field must use one of these domains: " . implode(', ', $allowedDomains) . '.');
                        }
                    };
                }
                break;

            case 'text':
            case 'textarea':
            case 'password':
                // Champs texte: string + min/max/pattern si configurés
                $rules[] = 'string';
                $rules = $this->addStringRules($rules, $vr);

                if (in_array($field->type, ['text', 'textarea'], true)) {
                    $rules = $this->addForbiddenWordsRule($rules, $vr);
                }
                break;

            case 'phone':
                $rules[] = 'string';
                $rules = $this->addStringRules($rules, $vr);
                $rules = $this->addPhoneCountryRule($rules, $vr);
                break;

            case 'number':
                // Doit être un nombre
                $rules[] = 'numeric';

                // Valeur minimum
                if (isset($vr['min']) && $vr['min'] !== null) {
                    $rules[] = 'min:' . $vr['min'];
                }

                // Valeur maximum
                if (isset($vr['max']) && $vr['max'] !== null) {
                    $rules[] = 'max:' . $vr['max'];
                }

                // Step: valeur multiple de X
                if (!empty($vr['step']) && $vr['step'] !== 'any') {
                    $rules[] = 'multiple_of:' . $vr['step'];
                }
                break;

            case 'date':
                // Format accepté: YYYY-MM-DD
                $rules[] = 'date_format:Y-m-d';

                // Date minimum
                if (!empty($vr['min_date'])) {
                    $rules[] = 'after_or_equal:' . $vr['min_date'];
                }

                // Date maximum
                if (!empty($vr['max_date'])) {
                    $rules[] = 'before_or_equal:' . $vr['max_date'];
                }
                break;

            case 'select':
            case 'radio':
                // On récupère les options autorisées du champ
                $options = $field->options->pluck('value')->toArray();

                if (!empty($options)) {
                    if ($field->type === 'select' && !empty($vr['multiple'])) {
                        // Select multiple: la valeur doit être un tableau
                        $rules[] = 'array';
                    } else {
                        // Select simple ou radio: la valeur doit être dans les options
                        $rules[] = 'string';
                        $rules[] = 'in:' . implode(',', $options);
                    }
                }
                break;

            case 'checkbox':
                $options = $field->options->pluck('value')->toArray();

                // Règle personnalisée parce que checkbox peut être une valeur ou un tableau
                $rules[] = function ($attribute, $value, $fail) use ($options, $vr) {
                    $values = is_array($value) ? $value : [$value];

                    // Vérifie que chaque valeur choisie existe dans les options
                    if (!empty($options)) {
                        foreach ($values as $item) {
                            if (!in_array($item, $options)) {
                                $fail("The selected {$attribute} is invalid.");
                            }
                        }
                    }

                    // Minimum de choix
                    if (!empty($vr['min_selections']) && count($values) < $vr['min_selections']) {
                        $fail("You must select at least {$vr['min_selections']} options.");
                    }

                    // Maximum de choix
                    if (!empty($vr['max_selections']) && count($values) > $vr['max_selections']) {
                        $fail("You can select at most {$vr['max_selections']} options.");
                    }
                };
                break;

            case 'file':
                // Règles de base pour fichier
                $fileRules = ['file'];

                // Types de fichiers autorisés
                if (!empty($vr['allowed_types'])) {
                    $types = $vr['allowed_types'];

                    // Si "*" est présent, ça veut dire tous les fichiers
                    $mimes = array_filter($types, fn($t) => $t !== '*');

                    if (!empty($mimes)) {
                        $expanded = [];

                        foreach ($mimes as $m) {
                            if ($m === 'image/*') {
                                $expanded = array_merge($expanded, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                            } elseif ($m === 'application/pdf') {
                                $expanded[] = 'pdf';
                            } elseif (str_contains($m, 'doc')) {
                                $expanded = array_merge($expanded, ['doc', 'docx', 'odt']);
                            } elseif (str_contains($m, 'xls')) {
                                $expanded = array_merge($expanded, ['xls', 'xlsx', 'csv']);
                            } else {
                                $expanded[] = ltrim($m, '.');
                            }
                        }

                        // Exemple: mimes:jpg,png,pdf
                        $fileRules[] = 'mimes:' . implode(',', array_unique($expanded));
                    }
                }

                // Taille max en KB, car Laravel utilise les KB
                $maxMb = $vr['max_size_mb'] ?? 10;
                $fileRules[] = 'max:' . ($maxMb * 1024);

                if (!empty($vr['multiple'])) {
                    // Plusieurs fichiers: le champ principal est un tableau
                    $rules[] = 'array';
                    $rules[] = 'max:10';
                } else {
                    // Un seul fichier: on applique directement les règles fichier
                    $rules = array_merge($rules, $fileRules);
                }
                break;

            case 'button':
                // Le bouton n'est pas un champ à valider
                $rules = [];
                break;

            case 'divider':
                // Divider est visuel, donc pas vraiment de validation
                $rules[] = 'nullable';
                break;

            default:
                // Par défaut, on considère que c'est une string
                $rules[] = 'string';
        }

        return $rules;
    }

    /**
     * Génère le tableau complet des règles pour tous les champs.
     *
     * Exemple résultat:
     * [
     *   'fields.5' => ['required', 'string', 'min:3'],
     *   'fields.6' => ['required', 'numeric', 'min:18'],
     * ]
     */
    public function generateForStep($fields): array
    {
        $validationRules = [];

        foreach ($fields as $field) {
            // On ignore les boutons: ils ne contiennent pas de réponse utilisateur
            if (in_array($field->type, ['button', 'submit'], true)) {
                continue;
            }

            // Génère les règles pour ce champ
            $fieldRules = $this->generateRules($field);

            if (!empty($fieldRules)) {
                // Exemple: fields.5
                $requestKey = $this->requestKey($field);

                // On associe la clé request aux règles Laravel
                $validationRules[$requestKey] = $fieldRules;

                // Pour checkbox: valider chaque élément du tableau
                if ($field->type === 'checkbox') {
                    $options = $field->options->pluck('value')->toArray();

                    if (!empty($options)) {
                        $validationRules[$requestKey . '.*'] = [
                            'string',
                            'in:' . implode(',', $options),
                        ];
                    }
                }

                // Pour fichier multiple: valider chaque fichier
                if ($field->type === 'file' && !empty($field->validation_rules['multiple'])) {
                    $vr = $field->validation_rules;

                    $singleFileRules = ['file'];

                    if (!empty($vr['max_size_mb'])) {
                        $singleFileRules[] = 'max:' . ($vr['max_size_mb'] * 1024);
                    }

                    $validationRules[$requestKey . '.*'] = $singleFileRules;
                }

                // Pour select multiple: valider chaque option choisie
                if ($field->type === 'select' && !empty($field->validation_rules['multiple'])) {
                    $options = $field->options->pluck('value')->toArray();

                    if (!empty($options)) {
                        $validationRules[$requestKey . '.*'] = [
                            'string',
                            'in:' . implode(',', $options),
                        ];
                    }
                }
            }
        }

        return $validationRules;
    }
}
