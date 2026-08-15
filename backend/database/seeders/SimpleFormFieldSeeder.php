<?php

namespace Database\Seeders;

use App\Models\FieldOption;
use App\Models\FormField;
use Illuminate\Database\Seeder;

class SimpleFormFieldSeeder extends Seeder
{
    public function run(): void
    {
        $fields = [
            ['label' => 'Text Input', 'type' => 'text', 'placeholder' => 'Enter text'],
            ['label' => 'Textarea', 'type' => 'textarea', 'placeholder' => 'Enter long text'],
            ['label' => 'Number', 'type' => 'number', 'placeholder' => 'Enter number'],
            ['label' => 'Email', 'type' => 'email', 'placeholder' => 'name@example.com'],
            ['label' => 'Password', 'type' => 'password', 'placeholder' => 'Enter password'],
            ['label' => 'Select', 'type' => 'select', 'placeholder' => 'Choose an option'],
            ['label' => 'Radio Group', 'type' => 'radio'],
            ['label' => 'Checkbox Group', 'type' => 'checkbox'],
            ['label' => 'Date', 'type' => 'date'],
            ['label' => 'File Upload', 'type' => 'file'],
            ['label' => 'Phone', 'type' => 'phone', 'placeholder' => '+216 00 000 000'],
            ['label' => 'Divider', 'type' => 'divider'],
            ['label' => 'Button', 'type' => 'button'],
        ];

        foreach ($fields as $index => $fieldData) {
            $field = FormField::updateOrCreate(
                [
                    'label' => $fieldData['label'],
                    'type' => $fieldData['type'],
                    'is_palette_component' => true,
                ],
                [
                    ...$fieldData,
                    'step_id' => null,
                    'is_required' => false,
                    'validation_rules' => null,
                    'field_order' => $index + 1,
                    'column_index' => 1,
                    'column_span' => 1,
                    'is_palette_component' => true,
                ]
            );

            if (in_array($field->type, ['select', 'radio', 'checkbox'], true)) {
                foreach (['Option 1', 'Option 2'] as $optionIndex => $label) {
                    FieldOption::updateOrCreate(
                        [
                            'field_id' => $field->id,
                            'value' => strtolower(str_replace(' ', '_', $label)),
                        ],
                        [
                            'label' => $label,
                            'option_order' => $optionIndex + 1,
                        ]
                    );
                }
            }
        }
    }
}
