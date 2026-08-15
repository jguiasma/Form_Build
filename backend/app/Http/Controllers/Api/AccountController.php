<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index()
    {
        return response()->json(Account::with(['role', 'profile'])->paginate(15));
    }

   public function store(Request $request)
    {
        $rules = Account::validationRules();
        $rules['specialty'] = ['nullable', 'string', 'max:255'];
        $data = $request->validate($rules);

        $account = Account::create(collect($data)
            ->only(['name', 'email', 'phone_number', 'role_id', 'biometric_template', 'biometric_enabled'])
            ->toArray());

        if (!empty($data['specialty'])) {
            $account->profile()->create([
                'specialty' => $data['specialty'],
            ]);
        }

        return response()->json([
            'message' => __('account.created'),
            'data' => $account->load(['role', 'profile'])
        ], 201);
    }

    public function show(Account $account)
    {
        return response()->json($account->load(['role', 'profile']));
    }

   public function update(Request $request, Account $account)
    {
        $rules = Account::validationRules();
        $rules['email'] = ['required', 'string', 'email', 'unique:accounts,email,' . $account->id, 'max:254'];
        $rules['specialty'] = ['nullable', 'string', 'max:255'];
        $data = $request->validate($rules);

        $account->update(collect($data)
            ->only(['name', 'email', 'phone_number', 'role_id', 'biometric_template', 'biometric_enabled'])
            ->toArray());

        if (array_key_exists('specialty', $data)) {
            $account->profile()->updateOrCreate(
                ['account_id' => $account->id],
                ['specialty' => $data['specialty']]
            );
        }

        return response()->json([
            'message' => __('account.updated'),
            'data' => $account->load(['role', 'profile'])
        ]);
    }

    public function destroy(Account $account)
    {
        if ($account->forms()->exists() || $account->responses()->exists()) {
            return response()->json([
                'message' => 'This account cannot be deleted because it is already used by forms or submissions.',
            ], 422);
        }

        $account->delete();
        return response()->json(['message' => __('account.deleted')]);
    }
}
