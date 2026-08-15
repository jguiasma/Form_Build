<?php

namespace App\Services\Ai;

use App\Models\AiModelConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use RuntimeException;

class FormGenerationService
{
    public function __construct(
        private FormSchemaNormalizer $normalizer
    ) {}

    public function generate(string $prompt, ?array $currentSchema = null): array
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }

        $userPrompt = $this->buildUserPrompt($prompt, $currentSchema);

        $configs = AiModelConfig::where('is_active', true)
            ->orderBy('priority')
            ->get();

        if ($configs->isEmpty()) {
            throw new RuntimeException('No active AI model configured.');
        }

        foreach ($configs as $config) {
            try {
                if ($this->monthlyBudgetExceeded($config, $userPrompt)) {
                    $config->update([
                        'is_active' => false,
                        'last_error' => 'Monthly app token budget exceeded.',
                    ]);

                    throw new RuntimeException('Monthly app token budget exceeded.');
                }

                $result = match ($config->provider) {
                    'github_models' => $this->generateWithGithubModels($userPrompt, $config),
                    'openai' => $this->generateWithOpenAi($userPrompt, $config),
                    default => throw new RuntimeException("Unsupported provider: {$config->provider}"),
                };

                $this->recordTokenUsage($config, $result['usage'] ?? []);

                $config->update([
                    'last_error' => null,
                    'last_success_at' => now(),
                ]);

                return $this->normalizer->normalize($result['schema']);
            } catch (\Throwable $e) {
                $config->update([
                    'last_error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException('All configured AI models failed.');
    }

    private function generateWithGithubModels(string $prompt, AiModelConfig $config): array
    {
        $response = $this->httpClient($config)
            ->timeout(90)
            ->post('https://models.github.ai/inference/chat/completions', [
                'model' => $config->model_name,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->systemPrompt(),
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'response_format' => [
                    'type' => 'json_object',
                ],
                'temperature' => (float) $config->temperature,
                'max_tokens' => $config->max_tokens,
            ]);

        if ($response->failed()) {
            throw new RuntimeException($response->body());
        }

        $content = $response->json('choices.0.message.content');

        return [
            'schema' => $this->decodeJson($content),
            'usage' => $response->json('usage') ?? [],
        ];
    }

    private function generateWithOpenAi(string $prompt, AiModelConfig $config): array
    {
        $response = $this->httpClient($config)
            ->timeout(90)
            ->post('https://api.openai.com/v1/responses', [
                'model' => $config->model_name,
                'instructions' => $this->systemPrompt(),
                'input' => $prompt,
                'text' => [
                    'format' => [
                        'type' => 'json_object',
                    ],
                ],
                'temperature' => (float) $config->temperature,
                'max_output_tokens' => $config->max_tokens,
            ]);

        if ($response->failed()) {
            throw new RuntimeException($response->body());
        }

        $content = $this->extractOpenAiText($response->json());

        return [
            'schema' => $this->decodeJson($content),
            'usage' => $response->json('usage') ?? [],
        ];
    }

    private function systemPrompt(): string
    {
        return <<<PROMPT
You generate JSON schemas for a form builder.

Return JSON only.

The root object must contain:
title, description, steps.

Allowed field types:
text, textarea, email, number, date, select, radio, checkbox, file, phone, password, divider, button.

Use button only when the user asks for a visible call-to-action button. Do not add submit buttons automatically.

Each step must contain:
title, description, step_order, is_required, fields.

Each field must contain:
label, type, placeholder, default_value, description, custom_error_message, is_required, validation_rules, field_order, column_index, column_span, options.

Options must be objects with:
label, value, option_order.

Validation rules can include:
min_length, max_length, pattern, min, max, step, min_date, max_date, allowed_types, max_size_mb, multiple.

If an existing schema is provided, update that schema according to the user request.
Preserve existing steps and fields unless the user explicitly asks to remove or replace them.
Return the complete updated schema, not only the new fields.
PROMPT;
    }

    private function buildUserPrompt(string $prompt, ?array $currentSchema): string
    {
        if (!$currentSchema || !$this->schemaHasFields($currentSchema)) {
            return $prompt;
        }

        return "User request:\n{$prompt}\n\nExisting form schema:\n"
            . json_encode($this->schemaForPrompt($currentSchema), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            . "\n\nModify the existing schema according to the request and return the complete updated schema.";
    }

    private function schemaForPrompt(array $schema): array
    {
        return [
            'title' => $schema['title'] ?? null,
            'description' => $schema['description'] ?? null,
            'steps' => collect($schema['steps'] ?? [])->map(function (array $step) {
                return [
                    'title' => $step['title'] ?? null,
                    'description' => $step['description'] ?? null,
                    'step_order' => $step['step_order'] ?? null,
                    'is_required' => $step['is_required'] ?? true,
                    'fields' => collect($step['fields'] ?? [])->map(function (array $field) {
                        return [
                            'label' => $field['label'] ?? null,
                            'type' => $field['type'] ?? null,
                            'placeholder' => $field['placeholder'] ?? null,
                            'default_value' => $field['default_value'] ?? null,
                            'description' => $field['description'] ?? null,
                            'custom_error_message' => $field['custom_error_message'] ?? null,
                            'is_required' => $field['is_required'] ?? false,
                            'validation_rules' => $field['validation_rules'] ?? null,
                            'field_order' => $field['field_order'] ?? null,
                            'column_index' => $field['column_index'] ?? 1,
                            'column_span' => $field['column_span'] ?? 1,
                            'options' => collect($field['options'] ?? [])->map(fn (array $option) => [
                                'label' => $option['label'] ?? null,
                                'value' => $option['value'] ?? null,
                                'option_order' => $option['option_order'] ?? null,
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    private function schemaHasFields(array $schema): bool
    {
        foreach ($schema['steps'] ?? [] as $step) {
            foreach ($step['fields'] ?? [] as $field) {
                if (!in_array(($field['type'] ?? null), ['button', 'divider'], true)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function httpClient(AiModelConfig $config): PendingRequest
    {
        $client = Http::withToken($config->api_key);

        if (app()->environment('local')) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    private function decodeJson(?string $content): array
    {
        if (!$content) {
            throw new RuntimeException('AI returned empty content.');
        }

        $json = json_decode($content, true);

        if (!is_array($json)) {
            throw new RuntimeException('AI returned invalid JSON.');
        }

        return $json;
    }

    private function extractOpenAiText(array $response): string
    {
        foreach ($response['output'] ?? [] as $item) {
            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'output_text') {
                    return $content['text'] ?? '';
                }
            }
        }

        throw new RuntimeException('No OpenAI output text found.');
    }

    private function monthlyBudgetExceeded(AiModelConfig $config, string $prompt): bool
    {
        if (!$config->monthly_token_budget) {
            return false;
        }

        $usedThisMonth = $config->token_usage_month === now()->format('Y-m')
            ? (int) $config->monthly_tokens_used
            : 0;

        $remaining = $config->monthly_token_budget - $usedThisMonth;

        if ($remaining <= 0) {
            return true;
        }

        $estimatedInputTokens = $this->estimateTokens($this->systemPrompt() . "\n" . $prompt);
        $estimatedMaxRequestTokens = $estimatedInputTokens + (int) $config->max_tokens;

        return $remaining < $estimatedMaxRequestTokens;
    }

    private function recordTokenUsage(AiModelConfig $config, array $usage): void
    {
        $totalTokens = $usage['total_tokens'] ?? null;

        if ($totalTokens === null) {
            return;
        }

        $currentMonth = now()->format('Y-m');
        $currentUsed = $config->token_usage_month === $currentMonth
            ? (int) $config->monthly_tokens_used
            : 0;

        $config->forceFill([
            'monthly_tokens_used' => $currentUsed + (int) $totalTokens,
            'token_usage_month' => $currentMonth,
        ])->save();
    }

    private function estimateTokens(string $text): int
    {
        return (int) ceil(strlen($text) / 4);
    }
}
