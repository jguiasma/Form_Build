<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AiModelConfig;
use App\Models\BiometricAttemptLog;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormResponse;
use App\Models\FormType;

class HomeController extends Controller
{
    public function index()
    {
        $currentMonth = now()->format('Y-m');

        $totalResponses = FormResponse::count();
        $completedResponses = FormResponse::where('status', 'completed')->count();
        $completionRate = $totalResponses > 0
            ? round(($completedResponses / $totalResponses) * 100)
            : 0;

        $biometricAttempts = BiometricAttemptLog::count();
        $biometricSuccess = BiometricAttemptLog::where('status', 'success')->count();
        $biometricSuccessRate = $biometricAttempts > 0
            ? round(($biometricSuccess / $biometricAttempts) * 100)
            : 0;

        $aiConfigs = AiModelConfig::all();
        $monthlyTokensUsed = $aiConfigs->sum(fn ($config) => $config->token_usage_month === $currentMonth
            ? (int) $config->monthly_tokens_used
            : 0);
        $monthlyTokenBudget = $aiConfigs->sum(fn ($config) => (int) ($config->monthly_token_budget ?? 0));

        $stats = [
            'accounts' => Account::count(),
            'admin_accounts' => Account::whereHas('role', fn ($query) => $query->where('type', 'admin'))->count(),
            'user_accounts' => Account::whereHas('role', fn ($query) => $query->where('type', 'user'))->count(),
            'biometric_accounts' => Account::where('biometric_enabled', true)->count(),

            'forms' => Form::count(),
            'published_forms' => Form::where('status', 'published')->count(),
            'draft_forms' => Form::where('status', 'draft')->count(),
            'archived_forms' => Form::where('status', 'archived')->count(),
            'form_types' => FormType::count(),
            'active_form_types' => FormType::where('is_active', true)->count(),
            'palette_fields' => FormField::where('is_palette_component', true)->count(),

            'responses' => $totalResponses,
            'completed_responses' => $completedResponses,
            'incomplete_responses' => FormResponse::where('status', '!=', 'completed')->count(),
            'completion_rate' => $completionRate,

            'biometric_attempts' => $biometricAttempts,
            'biometric_success' => $biometricSuccess,
            'biometric_failed' => BiometricAttemptLog::where('status', '!=', 'success')->count(),
            'biometric_blocked' => BiometricAttemptLog::where('status', 'blocked')->count(),
            'biometric_today' => BiometricAttemptLog::whereDate('created_at', today())->count(),
            'biometric_success_rate' => $biometricSuccessRate,

            'ai_models' => $aiConfigs->count(),
            'active_ai_models' => $aiConfigs->where('is_active', true)->count(),
            'ai_monthly_tokens_used' => $monthlyTokensUsed,
            'ai_monthly_token_budget' => $monthlyTokenBudget,
            'ai_budget_remaining' => $monthlyTokenBudget > 0 ? max(0, $monthlyTokenBudget - $monthlyTokensUsed) : null,
        ];

        $recentBiometricLogs = BiometricAttemptLog::with(['account', 'form'])
            ->latest()
            ->limit(5)
            ->get();

        $aiModels = $aiConfigs
            ->sortBy('priority')
            ->take(5);

        return view('dashboard.home', compact('stats', 'recentBiometricLogs', 'aiModels', 'currentMonth'));
    }
}
