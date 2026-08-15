<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AiModelConfig;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiModelConfigController extends Controller
{
    public function index()
    {
        $configs = AiModelConfig::query()
            ->orderBy('priority')
            ->get();

        return view('dashboard.ai-models.index', compact('configs'));
    }

    public function create()
    {
        return view('dashboard.ai-models.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider' => ['required', 'in:openai,gemini,anthropic,github_models'],
            'model_name' => ['required', 'string', 'max:255'],
            'api_key' => ['required', 'string'],
            'priority' => ['required', 'integer', 'min:1', Rule::unique('ai_model_configs', 'priority')],
            'is_active' => ['nullable', 'boolean'],
            'max_tokens' => ['nullable', 'integer', 'min:100', 'max:20000'],
            'monthly_token_budget' => ['nullable', 'integer', 'min:1'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['temperature'] = 0.3;

        AiModelConfig::create($data);

        return redirect()
            ->route('dashboard.ai-models.index')
            ->with('success', 'AI model config created successfully.');
    }

    public function edit(AiModelConfig $aiModel)
    {
        return view('dashboard.ai-models.edit', compact('aiModel'));
    }

    public function update(Request $request, AiModelConfig $aiModel)
    {
        $data = $request->validate([
            'provider' => ['required', 'in:openai,gemini,anthropic,github_models'],
            'model_name' => ['required', 'string', 'max:255'],
            'api_key' => ['nullable', 'string'],
            'priority' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('ai_model_configs', 'priority')->ignore($aiModel->id),
            ],
            'is_active' => ['nullable', 'boolean'],
            'max_tokens' => ['nullable', 'integer', 'min:100', 'max:20000'],
            'monthly_token_budget' => ['nullable', 'integer', 'min:1'],
        ]);

        if (empty($data['api_key'])) {
            unset($data['api_key']);
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['temperature'] = 0.3;

        $aiModel->update($data);

        return redirect()
            ->route('dashboard.ai-models.index')
            ->with('success', 'AI model config updated.');
    }

    public function destroy(AiModelConfig $aiModel)
    {
        $aiModel->delete();

        return redirect()
            ->route('dashboard.ai-models.index')
            ->with('success', 'AI model config deleted.');
    }
}
