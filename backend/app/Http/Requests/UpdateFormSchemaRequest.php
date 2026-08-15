<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFormSchemaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Allowed as long as authenticated through API routes
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'require_biometrics' => 'nullable|boolean',
            'steps' => 'present|array',
            'steps.*.id' => 'nullable',
            'steps.*.title' => 'required|string|max:255',
            'steps.*.description' => 'nullable|string',
            'steps.*.step_order' => 'required|integer|min:1',
            'steps.*.is_required' => 'nullable|boolean',
            'steps.*.fields' => 'present|array',
            'steps.*.fields.*.id' => 'nullable',
            'steps.*.fields.*.label' => 'required|string|max:255',
            'steps.*.fields.*.type' => 'required|string|in:text,textarea,number,email,password,select,radio,checkbox,date,file,phone,divider,button',
            'steps.*.fields.*.placeholder' => 'nullable|string|max:255',
            'steps.*.fields.*.default_value' => 'nullable|string|max:255',
            'steps.*.fields.*.description' => 'nullable|string',
            'steps.*.fields.*.custom_error_message' => 'nullable|string|max:255',
            'steps.*.fields.*.is_required' => 'nullable|boolean',
            'steps.*.fields.*.validation_rules' => 'nullable|array',
            'steps.*.fields.*.field_order' => 'required|integer|min:1',
            'steps.*.fields.*.column_index' => 'nullable|integer|min:1',
            'steps.*.fields.*.column_span' => 'nullable|integer|min:1',
            'steps.*.fields.*.options' => 'nullable|array',
            'steps.*.fields.*.options.*.id' => 'nullable',
            'steps.*.fields.*.options.*.label' => 'required|string|max:255',
            'steps.*.fields.*.options.*.value' => 'required|string|max:255',
            'steps.*.fields.*.options.*.option_order' => 'nullable|integer',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ($this->input('steps', []) as $stepIndex => $step) {
                foreach (($step['fields'] ?? []) as $fieldIndex => $field) {
                    $defaultValue = $field['default_value'] ?? null;
                    $rules = $field['validation_rules'] ?? [];

                    if (($field['type'] ?? null) === 'email' && filled($defaultValue) && !filter_var($defaultValue, FILTER_VALIDATE_EMAIL)) {
                        $validator->errors()->add(
                            "steps.$stepIndex.fields.$fieldIndex.default_value",
                            'The default value must be a valid email address.'
                        );
                    }

                    $min = $rules['min'] ?? null;
                    $max = $rules['max'] ?? null;

                    if (($field['type'] ?? null) === 'number' && filled($min) && filled($max) && is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                        $validator->errors()->add(
                            "steps.$stepIndex.fields.$fieldIndex.validation_rules.min",
                            'The minimum value must be less than or equal to the maximum value.'
                        );
                    }

                    $minLength = $rules['min_length'] ?? null;
                    $maxLength = $rules['max_length'] ?? null;

                    if (filled($minLength) && filled($maxLength) && is_numeric($minLength) && is_numeric($maxLength) && (int) $minLength > (int) $maxLength) {
                        $validator->errors()->add(
                            "steps.$stepIndex.fields.$fieldIndex.validation_rules.min_length",
                            'The minimum length must be less than or equal to the maximum length.'
                        );
                    }

                    $minDate = $rules['min_date'] ?? null;
                    $maxDate = $rules['max_date'] ?? null;

                    if (($field['type'] ?? null) === 'date' && filled($minDate) && filled($maxDate) && $minDate > $maxDate) {
                        $validator->errors()->add(
                            "steps.$stepIndex.fields.$fieldIndex.validation_rules.min_date",
                            'The minimum date must be before or equal to the maximum date.'
                        );
                    }

                    $pattern = $rules['pattern'] ?? null;

                    if (filled($pattern)) {
                        $safePattern = str_replace('~', '\~', $pattern);

                        if (@preg_match('~' . $safePattern . '~', '') === false) {
                            $validator->errors()->add(
                                "steps.$stepIndex.fields.$fieldIndex.validation_rules.pattern",
                                'The regex pattern is invalid.'
                            );
                        }
                    }
                }
            }
        });
    }
}
