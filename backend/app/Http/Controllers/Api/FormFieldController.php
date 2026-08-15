<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormField;
use App\Models\FormStep;

class FormFieldController extends Controller
{
    public function index()
    {
        return response()->json(
            FormField::with(['options'])->paginate(15)
        );
    }

    public function paletteComponents()
    {
        $query = FormField::where('is_palette_component', true)
            ->whereIn('type', FormField::SIMPLE_TYPES)
            ->with(['options'])
            ->orderBy('field_order');

        return response()->json(
            $query->get()
                ->groupBy(fn() => 'Simple Components')
        );
    }

    public function store(Request $request)
    {
        $rules = FormField::validationRules();
        $rules['step_id'] = 'nullable';

        $data = $request->validate($rules);
        $field = FormField::create($data);

        return response()->json(
            $field->load(['options']),
            201
        );
    }

    public function show(FormField $formField)
    {
        return response()->json($formField->load(['options']));
    }

    public function update(Request $request, FormField $formField)
    {
        $rules = FormField::validationRules();
        $rules['step_id'] = 'nullable';

        $data = $request->validate($rules);
        $formField->update($data);

        return response()->json($formField->load(['options']));
    }

    public function destroy(FormField $formField)
    {
        $formField->delete();
        return response()->json(['message' => __('form_fields.deleted')]);
    }

    public function reorderFields(Request $request, FormStep $step)
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'exists:form_fields,id'],
        ]);

        foreach ($data['order'] as $index => $fieldId) {
            $step->fields()
                ->whereKey($fieldId)
                ->update([
                    'field_order' => $index + 1,
                    'column_index' => 1,
                ]);
        }

        return response()->json([
            'success' => true,
        ]);
    }
}
