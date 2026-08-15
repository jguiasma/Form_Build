<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BiometricAttemptLog;
use App\Models\Form;
use App\Models\Role;
use App\Notifications\SendBiometricAccessLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class BiometricVerificationController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const BLOCK_MINUTES = 15;
    private const MATCH_DISTANCE_THRESHOLD = 0.5;

    public function sendAccessLink(Request $request, Form $form)
    {
        if ($form->status !== 'published') {
            abort(404);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'name' => ['required_if:action,signup', 'nullable', 'string', 'max:255'],
            'action' => ['required', 'string', 'in:signin,signup'],
            'biometric_consent' => ['accepted'],
        ]);

        $form->load('type');

        if (($form->type?->slug) !== 'require_biometrics_and_signup') {
            return response()->json(['message' => 'This form does not require biometric email access.'], 422);
        }

        $userRoleId = Role::where('type', 'user')->value('id') ?? Role::query()->value('id');
        $account = Account::where('email', $data['email'])->first();

        if ($data['action'] === 'signin' && !$account) {
            return response()->json([
                'message' => 'No account found for this email. Please sign up first.',
            ], 422);
        }

        if (!$account) {
            $account = Account::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => $userRoleId,
                'biometric_enabled' => false,
            ]);
        }

        if ($data['action'] === 'signup') {
            $token = Str::random(64);

            Cache::put('biometric_access:' . $token, [
                'account_id' => $account->id,
                'form_id' => $form->id,
                'action' => 'signup',
            ], now()->addMinutes(30));

            return response()->json([
                'success' => true,
                'message' => 'Account created. Please register your face to continue.',
                'biometric_access_token' => $token,
            ]);
        }

        $token = Str::random(64);

        Cache::put('biometric_access:' . $token, [
            'account_id' => $account->id,
            'form_id' => $form->id,
            'action' => 'signin',
        ], now()->addMinutes(30));

        $shareLink = $form->versions()->latest()->value('share_link');
        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');
        $link = "{$frontendUrl}/f/{$shareLink}?biometric_access_token={$token}";

        Notification::route('mail', $data['email'])
            ->notify(new SendBiometricAccessLink($link, $form->title));

        return response()->json([
            'success' => true,
            'message' => 'Secure biometric link sent. Check your email.',
        ]);
    }

    public function verify(Request $request, Form $form)
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric'],
            'biometric_access_token' => ['nullable', 'string'],
            'liveness_passed' => ['required', 'boolean'],
        ]);

        $account = $this->accountFromRequest($request, $form);
        $biometricAccess = $this->biometricAccessFromRequest($request, $form);
        $accessAction = $biometricAccess['action'] ?? null;

        if (!$account) {
            $this->logAttempt($request, null, $form, 'failed', 'invalid_or_expired_link');

            return response()->json(['message' => 'Invalid or expired biometric link.'], 401);
        }

        if ($this->isBlocked($account)) {
            $this->logAttempt($request, $account, $form, 'blocked', 'too_many_failed_attempts');

            return response()->json([
                'message' => 'Too many failed biometric attempts. Try again later.',
                'blocked_until' => $account->biometric_blocked_until,
            ], 429);
        }

        if (!$request->boolean('liveness_passed')) {
            $this->registerFailedAttempt($request, $account, $form, 'liveness_failed');

            if ($account->refresh()->biometric_blocked_until?->isFuture()) {
                return response()->json([
                    'message' => 'Too many failed biometric attempts. Try again later.',
                    'blocked_until' => $account->biometric_blocked_until,
                ], 429);
            }

            return response()->json([
                'message' => 'Liveness check failed. Please use your live face and try again.',
            ], 422);
        }

        $currentDescriptor = array_map('floatval', $data['descriptor']);

        if (!$account->hasBiometricTemplate()) {
            if ($accessAction !== 'signup') {
                $this->registerFailedAttempt($request, $account, $form, 'missing_biometric_template');

                if ($account->refresh()->biometric_blocked_until?->isFuture()) {
                    return response()->json([
                        'message' => 'Too many failed biometric attempts. Try again later.',
                        'blocked_until' => $account->biometric_blocked_until,
                    ], 429);
                }

                return response()->json([
                    'message' => 'No biometric profile found. Please sign up first.',
                ], 422);
            }

            $account->update([
                'biometric_template' => $currentDescriptor,
                'biometric_enabled' => true,
                'failed_biometric_attempts' => 0,
                'biometric_blocked_until' => null,
            ]);

            $distance = 0;
            $this->logAttempt($request, $account, $form, 'success', 'enrolled', $distance);
        } else {
            $distance = $this->euclideanDistance(
                $account->biometric_template,
                $currentDescriptor
            );

            if ($distance > self::MATCH_DISTANCE_THRESHOLD) {
                $this->registerFailedAttempt($request, $account, $form, 'face_mismatch', $distance);

                if ($account->refresh()->biometric_blocked_until?->isFuture()) {
                    return response()->json([
                        'message' => 'Too many failed biometric attempts. Try again later.',
                        'blocked_until' => $account->biometric_blocked_until,
                    ], 429);
                }

                return response()->json([
                    'message' => 'Face verification failed.',
                    'distance' => $distance,
                ], 422);
            }

            $account->update([
                'failed_biometric_attempts' => 0,
                'biometric_blocked_until' => null,
            ]);

            $this->logAttempt($request, $account, $form, 'success', 'matched', $distance);
        }

        $token = Str::random(64);

        Cache::put("biometric_verification:{$token}", [
            'account_id' => $account->id,
            'form_id' => $form->id,
            'distance' => $distance,
        ], now()->addMinutes(10));

        return response()->json([
            'success' => true,
            'message' => 'Face verified successfully.',
            'biometric_verification_token' => $token,
            'distance' => $distance,
            'enrolled' => $distance === 0,
        ]);
    }

    public function status(Request $request, Form $form)
    {
        $data = $request->validate([
            'biometric_access_token' => ['required', 'string'],
        ]);

        $access = $this->biometricAccessFromRequest($request, $form);

        if (!$access) {
            return response()->json(['message' => 'Invalid or expired biometric link.'], 401);
        }

        $account = Account::find($access['account_id']);

        if (!$account) {
            return response()->json(['message' => 'Invalid or expired biometric link.'], 401);
        }

        $blockedUntil = $this->isBlocked($account)
            ? $account->biometric_blocked_until
            : null;

        return response()->json([
            'blocked' => (bool) $blockedUntil,
            'blocked_until' => $blockedUntil,
            'message' => $blockedUntil
                ? 'Too many failed biometric attempts. Try again later.'
                : null,
        ]);
    }

    private function euclideanDistance(array $saved, array $current): float
    {
        $sum = 0;

        foreach ($saved as $index => $value) {
            $diff = (float) $value - (float) ($current[$index] ?? 0);
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    private function isBlocked(Account $account): bool
    {
        return $account->biometric_blocked_until
            && $account->biometric_blocked_until->isFuture();
    }

    private function registerFailedAttempt(
        Request $request,
        Account $account,
        Form $form,
        string $reason,
        ?float $distance = null
    ): void {
        $failedAttempts = ((int) $account->failed_biometric_attempts) + 1;
        $blockedUntil = $failedAttempts >= self::MAX_FAILED_ATTEMPTS
            ? now()->addMinutes(self::BLOCK_MINUTES)
            : null;

        $account->update([
            'failed_biometric_attempts' => $failedAttempts,
            'biometric_blocked_until' => $blockedUntil,
        ]);

        $this->logAttempt($request, $account, $form, 'failed', $reason, $distance);

        if ($blockedUntil) {
            Log::warning('Biometric account blocked after repeated failures.', [
                'account_id' => $account->id,
                'form_id' => $form->id,
                'ip_address' => $request->ip(),
                'blocked_until' => $blockedUntil->toDateTimeString(),
            ]);
        }
    }

    private function logAttempt(
        Request $request,
        ?Account $account,
        ?Form $form,
        string $status,
        ?string $reason = null,
        ?float $distance = null
    ): void {
        BiometricAttemptLog::create([
            'account_id' => $account?->id,
            'form_id' => $form?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => $status,
            'reason' => $reason,
            'distance' => $distance,
        ]);

        $recentFailedAttemptsFromIp = BiometricAttemptLog::query()
            ->where('ip_address', $request->ip())
            ->whereIn('status', ['failed', 'blocked'])
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        if ($recentFailedAttemptsFromIp >= self::MAX_FAILED_ATTEMPTS) {
            Log::warning('Suspicious biometric verification activity detected.', [
                'ip_address' => $request->ip(),
                'recent_failed_attempts' => $recentFailedAttemptsFromIp,
                'account_id' => $account?->id,
                'form_id' => $form?->id,
            ]);
        }
    }

    private function accountFromRequest(Request $request, Form $form): ?Account
    {
        if ($request->filled('biometric_access_token')) {
            $access = $this->biometricAccessFromRequest($request, $form);

            if (!$access) {
                return null;
            }

            return Account::find($access['account_id']);
        }

        $bearerToken = $request->bearerToken();

        if ($bearerToken) {
            $accessToken = PersonalAccessToken::findToken($bearerToken);
            $tokenable = $accessToken?->tokenable;

            if ($tokenable instanceof Account) {
                return $tokenable;
            }
        }

        return null;
    }

    private function biometricAccessFromRequest(Request $request, Form $form): ?array
    {
        if (!$request->filled('biometric_access_token')) {
            return null;
        }

        $access = Cache::get('biometric_access:' . $request->input('biometric_access_token'));

        if (
            !$access ||
            (int) $access['form_id'] !== (int) $form->id
        ) {
            return null;
        }

        return $access;
    }
}
