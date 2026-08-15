<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FormType;
use Illuminate\Http\Request;

class FormTypeController extends Controller
{
    public function index()
    {
        return response()->json(
            FormType::whereIn('slug', config('form_types.allowed_slugs', ['public']))
                ->where('is_active', true)
                ->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate(FormType::validationRules());
        $type = FormType::create($data);
        return response()->json(['data' => $type, 'message' => __('form_type.created')], 201);
    }

    public function show(FormType $formType)
    {
        return response()->json($formType->load('forms'));
    }

    public function update(Request $request, FormType $formType)
    {
        $data = $request->validate(FormType::validationRules());
        $formType->update($data);
        return response()->json(['data' => $formType, 'message' => __('form_type.updated')], 200);
    }

    public function destroy(FormType $formType)
    {
        if ($formType->forms()->exists()) {
            return response()->json([
                'message' => 'This form type cannot be deleted because it is already used by forms.',
            ], 422);
        }

        $formType->delete();
        return response()->json(['message' => __('form_type.deleted')]);
    }
}
