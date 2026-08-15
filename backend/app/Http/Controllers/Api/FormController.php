<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormResponse;
use App\Models\FormStep;
use App\Models\FormVersion;
use App\Services\FormPublishService;
use App\Services\ValidationRuleGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Cache;

class FormController extends Controller
{
    public function index()
    {
        $accountId = $this->accountIdFromBearerToken(request());
        $request = request();

        return response()->json(
            Form::with(['creator', 'type'])
                ->withCount([
                    'responses as completed_responses_count' => fn ($query) => $query->where('status', 'completed'),
                    'responses as incomplete_responses_count' => fn ($query) => $query->where('status', '!=', 'completed'),
                ])
                ->when($accountId, fn ($query) => $query->where('created_by', $accountId))
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
                ->when($request->filled('form_type_id'), fn ($query) => $query->where('form_type_id', $request->form_type_id))
                ->when($request->filled('search'), function ($query) use ($request) {
                    $search = $request->search;

                    $query->where(function ($query) use ($search) {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('id', $search);
                    });
                })
                ->latest()
                ->paginate(15)
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate(Form::validationRules());
        $data['created_by'] = $this->accountIdFromBearerToken($request);

        $form = Form::create($data);

        FormStep::create([
            'form_id' => $form->id,
            'title' => 'Step 1',
            'step_order' => 1,
            'is_required' => true,
        ]);

        return response()->json($form->load(['creator', 'steps.fields.options']), 201);
    }

    public function show(Form $form)
    {
        return response()->json(
            $form->load(['creator', 'type', 'steps.fields.options', 'versions'])
        );
    }

    public function publish(Request $request, Form $form, FormPublishService $publishService)
    {
        if ($form->status === 'archived') {
            return response()->json([
                'message' => 'Archived forms must be restored before publishing.',
            ], 422);
        }

        $version = DB::transaction(function () use ($form, $publishService) {
            $version = $publishService->publish($form->fresh());

            $form->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            return $version;
        });
        $frontendUrl = rtrim(
            $request->header('origin', env('FRONTEND_URL', 'http://localhost:5173')),
            '/'
        );

        return response()->json([
            'success' => true,
            'version' => $version->version,
            'uuid' => $version->share_link,
            'share_link' => $frontendUrl . '/f/' . $version->share_link,
        ]);
    }

    public function publicShow(string $uuid)
    {
        $version = FormVersion::where('share_link', $uuid)->latest()->firstOrFail();
        $form = $version->form()->firstOrFail();

        if ($form->status === 'archived') {
            abort(404);
        }

        $schema = $version->schema;
        $schema['form_version_id'] = $version->id;
        $schema['version'] = $version->version;

        return response()->json(['data' => $schema]);
    }

    public function start(Request $request, Form $form)
    {
        if ($form->status === 'archived') {
            abort(404);
        }

        $data = $request->validate([
            'form_version_id' => ['nullable', 'exists:form_versions,id'],
            'biometric_verification_token' => ['nullable', 'string'], //start form consume token
            'reader_email' => ['nullable', 'email', 'max:254'],

        ]);

        $versionId = $data['form_version_id'] ?? $form->versions()->latest()->value('id');

        if (! $versionId || ! $form->versions()->whereKey($versionId)->exists()) {
            abort(404);
        }
        $accountId = $this->accountIdFromBearerToken($request);
        //If valid, the response is marked biometrically verified. If missing/invalid, the form cannot start.
        $form->load('type');

$biometricData = [];

if (($form->type?->slug) === 'login_only') {
    if (empty($data['reader_email'])) {
        return response()->json(['message' => 'Reader email is required.'], 422);
    }

    $accountId = $this->readerAccountId($data['reader_email']);
}

if (($form->type?->slug) === 'require_biometrics_and_signup') {
    $verification = Cache::pull(
        'biometric_verification:' . ($data['biometric_verification_token'] ?? '')
    );

    if (
        !$verification ||
        (int) $verification['form_id'] !== (int) $form->id
    ) {
        return response()->json(['message' => 'Biometric verification required.'], 403);
    }

    $accountId = (int) $verification['account_id'];

    $biometricData = [
        'biometric_verified_at' => now(),
        'biometric_match_distance' => $verification['distance'] ?? null,
    ];
}

        $response = FormResponse::create([
            'form_id' => $form->id,
            'form_version_id' => $versionId,
            'account_id' => $accountId,
            'status' => 'in_progress',
            'started_at' => now(),
             ...$biometricData,

        ]);

        return response()->json([
            'response_id' => $response->id,
        ], 201);
    }

    public function submit(Request $request, Form $form, ValidationRuleGenerator $ruleGenerator)
    {
        $request->validate([
            'response_id' => ['required', 'exists:form_responses,id'],
            'fields' => ['nullable', 'array'],
        ]);

        $response = FormResponse::with(['form.type', 'version'])
            ->where('form_id', $form->id)
            ->whereKey($request->response_id)
            ->firstOrFail();

if (($response->form->type?->slug) === 'require_biometrics_and_signup') {
    if (!$response->account_id || !$response->biometric_verified_at) {
        return response()->json(['message' => 'Biometric verification required.'], 403);
    }
}

if (($response->form->type?->slug) === 'login_only' && !$response->account_id) {
    return response()->json(['message' => 'Reader email is required.'], 403);
}

        $allFields = $this->fieldsFromVersionSchema($response->version?->schema ?? []);
        $dynamicRules = $ruleGenerator->generateForStep($allFields);

        if (!empty($dynamicRules)) {
            $request->validate($dynamicRules);
        }

        $response->update([
            'status' => 'completed',
            'submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Form submitted successfully',
        ]);
    }

    public function update(Request $request, Form $form)
    {
        $data = $request->all();

        if ($form->status === 'archived') {
            $isRestoreRequest = count($data) === 1 && ($data['status'] ?? null) === 'draft';

            if (! $isRestoreRequest) {
                return response()->json([
                    'message' => 'Archived forms must be restored before editing.',
                ], 422);
            }
        }

        DB::transaction(function () use ($form, $data) {
            $formColumns = [
                'form_type_id',
                'title',
                'description',
                'created_by',
            ];

            if (!array_key_exists('steps', $data)) {
                $formColumns[] = 'status';
                $formColumns[] = 'published_at';
            }

            $form->update(collect($data)->only($formColumns)->toArray());

            if (array_key_exists('steps', $data) && $form->status === 'published') {
                $form->update([
                    'status' => 'draft',
                    'published_at' => null,
                ]);
            }

            if (!array_key_exists('steps', $data)) {
                return;
            }

            $fieldIdMap = [];
            $savedFields = [];
            $keptStepIds = [];

            foreach ($data['steps'] as $stepData) {
                $step = $form->steps()->updateOrCreate(
                    ['id' => is_numeric($stepData['id'] ?? null) ? $stepData['id'] : null],
                    [
                        'title' => $stepData['title'],
                        'description' => $stepData['description'] ?? null,
                        'step_order' => $stepData['step_order'] ?? 1,
                        'is_required' => $stepData['is_required'] ?? true,
                    ]
                );

                $keptStepIds[] = $step->id;
                $keptFieldIds = [];

                foreach (($stepData['fields'] ?? []) as $fieldData) {
                    $oldFieldId = $fieldData['id'] ?? null;
                    $field = $step->fields()->updateOrCreate(
                        ['id' => is_numeric($fieldData['id'] ?? null) ? $fieldData['id'] : null],
                        [
                            'label' => $fieldData['label'],
                            'type' => $fieldData['type'],
                            'placeholder' => $fieldData['placeholder'] ?? null,
                            'default_value' => $fieldData['default_value'] ?? null,
                            'description' => $fieldData['description'] ?? null,
                            'is_required' => $fieldData['is_required'] ?? false,
                            'field_order' => $fieldData['field_order'] ?? 1,
                            'column_index' => $fieldData['column_index'] ?? 1,
                            'column_span' => $fieldData['column_span'] ?? 1,
                            'validation_rules' => $fieldData['validation_rules'] ?? null,
                            'custom_error_message' => $fieldData['custom_error_message'] ?? null,
                        ]
                    );

                    if ($oldFieldId) {
                        $fieldIdMap[(string) $oldFieldId] = $field->id;
                    }

                    $savedFields[] = $field;
                    $keptFieldIds[] = $field->id;
                    $keptOptionIds = [];

                    foreach (($fieldData['options'] ?? []) as $optionIndex => $optionData) {
                        $optionPayload = collect($optionData)
                            ->only(['label', 'value', 'option_order'])
                            ->toArray();
                        $optionPayload['option_order'] = $optionPayload['option_order'] ?? $optionIndex + 1;

                        $option = $field->options()->updateOrCreate(
                            ['id' => is_numeric($optionData['id'] ?? null) ? $optionData['id'] : null],
                            $optionPayload
                        );

                        $keptOptionIds[] = $option->id;
                    }

                    $field->options()
                        ->when(count($keptOptionIds) > 0, fn ($query) => $query->whereNotIn('id', $keptOptionIds))
                        ->when(count($keptOptionIds) === 0, fn ($query) => $query)
                        ->delete();
                }

                $step->fields()
                    ->when(count($keptFieldIds) > 0, fn ($query) => $query->whereNotIn('id', $keptFieldIds))
                    ->when(count($keptFieldIds) === 0, fn ($query) => $query)
                    ->delete();
            }

            $form->steps()
                ->when(count($keptStepIds) > 0, fn ($query) => $query->whereNotIn('id', $keptStepIds))
                ->when(count($keptStepIds) === 0, fn ($query) => $query)
                ->delete();

            foreach ($savedFields as $field) {
                $rules = $field->validation_rules ?? [];
                $sourceFieldId = $rules['conditional_validation']['source_field_id'] ?? null;

                if ($sourceFieldId && isset($fieldIdMap[(string) $sourceFieldId])) {
                    $rules['conditional_validation']['source_field_id'] = $fieldIdMap[(string) $sourceFieldId];
                    $field->update(['validation_rules' => $rules]);
                }
            }
        });

        return response()->json($form->fresh()->load(['creator', 'steps.fields.options']));
    }

    private function fieldsFromVersionSchema(array $schema)
    {
        return collect($schema['steps'] ?? [])
            ->flatMap(function ($step) {
                return collect($step['fields'] ?? [])->map(function ($fieldData) {
                    $field = new \App\Models\FormField($fieldData);
                    $field->id = $fieldData['id'] ?? null;

                    $options = collect($fieldData['options'] ?? [])
                        ->map(fn ($optionData) => new \App\Models\FieldOption($optionData));

                    $field->setRelation('options', $options);

                    return $field;
                });
            });
    }

    public function destroy(Form $form)
    {
        $form->delete();
        return response()->json(['message' => 'Form deleted']);
    }

    public function responses(Form $form)
    {
        return response()->json([
            'data' => $form->responses()
                ->with(['answers.field', 'version', 'account'])
                ->latest()
                ->paginate(15),
        ]);
    }

    private function accountIdFromBearerToken(Request $request): ?int
    {
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($token);
        $account = $accessToken?->tokenable;

        return $account instanceof \App\Models\Account ? $account->id : null;
    }

    private function readerAccountId(string $email): ?int
    {
        $userRoleId = \App\Models\Role::where('type', 'user')->value('id');
        $account = \App\Models\Account::where('email', $email)->first();

        if ($account) {
            return $account->id;
        }

        return \App\Models\Account::create([
            'name' => strstr($email, '@', true),
            'email' => $email,
            'role_id' => $userRoleId,
        ])->id;
    }

    public function stats()
    {
        $accountId = $this->accountIdFromBearerToken(request());

        $forms = Form::query()
            ->when($accountId, fn ($query) => $query->where('created_by', $accountId));

        $formIds = (clone $forms)->pluck('id');

        $responses = FormResponse::query()
            ->whereIn('form_id', $formIds);

        $totalResponses = (clone $responses)->count();
        $completedResponses = (clone $responses)->where('status', 'completed')->count();
        $completionRate = $totalResponses > 0
            ? round(($completedResponses / $totalResponses) * 100, 1)
            : 0;

        return response()->json([
            'data' => [
                'total_forms' => (clone $forms)->count(),
                'active_forms' => (clone $forms)->where('status', 'published')->count(),
                'published_forms' => (clone $forms)->where('status', 'published')->count(),
                'draft_forms' => (clone $forms)->where('status', 'draft')->count(),
                'total_responses' => $totalResponses,
                'completion_rate' => $completionRate,
                'recent_submissions' => (clone $responses)
                    ->with(['form', 'account'])
                    ->latest()
                    ->limit(5)
                    ->get(),
                'chart_data' => [],
            ],
        ]);
    }

}
