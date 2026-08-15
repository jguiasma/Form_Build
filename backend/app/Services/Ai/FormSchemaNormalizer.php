<?php

namespace App\Services\Ai;

class FormSchemaNormalizer
{
    private array $allowedTypes = [
        'text',
        'textarea',
        'email',
        'number',
        'date',
        'select',
        'radio',
        'checkbox',
        'file',
        'phone',
        'password',
        'divider',
        'button',
    ];

    public function normalize(array $schema): array
    {
        $steps = $schema['steps'] ?? [];

        if (empty($steps) && !empty($schema['fields'])) {
            $steps = [[
                'title' => 'Step 1',
                'description' => null,
                'step_order' => 1,
                'is_required' => true,
                'fields' => $schema['fields'],
            ]];
        }

        $normalizedSteps = [];

        $stepOrder = 1;

        foreach ($steps as $step) {
            $fields = $step['fields'] ?? [];

            $normalizedSteps[] = [
                'title' => $step['title'] ?? 'Step ' . $stepOrder,
                'description' => $step['description'] ?? null,
                'step_order' => $stepOrder,
                'is_required' => (bool) ($step['is_required'] ?? true),
                'fields' => $this->normalizeFields($fields),
            ];

            $stepOrder++;
        }

        if (empty($normalizedSteps)) {
            $normalizedSteps[] = [
                'title' => 'Step 1',
                'description' => null,
                'step_order' => 1,
                'is_required' => true,
                'fields' => [],
            ];
        }

        return [
            'title' => $schema['title'] ?? 'Generated Form',
            'description' => $schema['description'] ?? null,
            'steps' => $normalizedSteps,
        ];
    }

    private function normalizeFields(array $fields): array
    {
        $normalized = [];

        foreach ($fields as $field) {
            if (($field['type'] ?? null) === 'section') {
                foreach (($field['fields'] ?? []) as $nestedField) {
                    $normalized[] = $this->normalizeField($nestedField, count($normalized) + 1);
                }

                continue;
            }

            $normalized[] = $this->normalizeField($field, count($normalized) + 1);
        }

        return $normalized;
    }

    private function normalizeField(array $field, int $order): array
    {
        $type = $field['type'] ?? 'text';

        if ($type === 'submit') {
            $type = 'button';
        }

        if (!in_array($type, $this->allowedTypes, true)) {
            $type = 'text';
        }

        return [
            'label' => $field['label'] ?? 'Untitled Field',
            'type' => $type,
            'placeholder' => $field['placeholder'] ?? null,
            'default_value' => $field['default_value'] ?? null,
            'description' => $field['description'] ?? null,
            'custom_error_message' => $field['custom_error_message'] ?? null,
            'is_required' => (bool) ($field['is_required'] ?? $field['required'] ?? false),
            'validation_rules' => $this->normalizeValidationRules($field),
            'field_order' => $order,
            'column_index' => $field['column_index'] ?? 1,
            'column_span' => $field['column_span'] ?? 1,
            'options' => $this->normalizeOptions($field['options'] ?? []),
        ];
    }

    private function normalizeValidationRules(array $field): ?array
    {
        $rules = $field['validation_rules'] ?? [];

        if (!empty($field['accept']) && empty($rules['allowed_types'])) {
            $rules['allowed_types'] = $field['accept'];
        }

        return empty($rules) ? null : $rules;
    }

    private function normalizeOptions(array $options): array
    {
        $normalized = [];

        $optionOrder = 1;

        foreach ($options as $option) {
            if (is_string($option)) {
                $normalized[] = [
                    'label' => $option,
                    'value' => strtolower(str_replace(' ', '_', $option)),
                    'option_order' => $optionOrder,
                ];

                $optionOrder++;
                continue;
            }

            $label = $option['label'] ?? 'Option ' . $optionOrder;

            $normalized[] = [
                'label' => $label,
                'value' => $option['value'] ?? strtolower(str_replace(' ', '_', $label)),
                'option_order' => $option['option_order'] ?? $optionOrder,
            ];

            $optionOrder++;
        }

        return $normalized;
    }

}
