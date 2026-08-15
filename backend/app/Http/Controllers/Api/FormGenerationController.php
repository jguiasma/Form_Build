<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Ai\FormGenerationService;
use Illuminate\Http\Request;

class FormGenerationController extends Controller
{
    public function generate(Request $request, FormGenerationService $service)
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'max:3000'],
            'current_schema' => ['nullable', 'array'],
        ]);

        try {
            $schema = $service->generate($data['prompt'], $data['current_schema'] ?? null);

            return response()->json([
                'data' => $schema,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Form generation failed.',
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
