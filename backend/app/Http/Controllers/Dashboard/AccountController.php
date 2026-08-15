<?php

namespace App\Http\Controllers\Dashboard;

use App\Exports\AccountsExport;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Role;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class AccountController extends Controller
{
    public function index()
    {
        return view('dashboard.accounts.index');
    }

    public function datatable()
    {
        $accounts = Account::with(['role', 'profile'])->select('accounts.*');

        return DataTables::of($accounts)
            ->addColumn('role', fn($row) => $row->role->type ?? '-')
            ->addColumn('actions', fn($row) => '
                <div class="d-flex gap-2">
                <a href="' . route('dashboard.accounts.show', $row->id) . '" class="btn-icon info" title="View">
                    <i class="bi bi-eye"></i>
                </a>
                <a href="' . route('dashboard.accounts.edit', $row->id) . '" class="btn-icon warning" title="Edit">
                    <i class="bi bi-pencil"></i>
                </a>
                <form action="' . route('dashboard.accounts.destroy', $row->id) . '" method="POST" style="display:inline">
                    ' . csrf_field() . method_field('DELETE') . '
                    <button class="btn-icon danger" title="Delete" onclick="return confirm(\'Are you sure?\')">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
                </div>
            ')
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function export(string $format)
    {
        $filename = 'accounts_' . now()->format('Y_m_d_His');

        return match($format) {
            'xlsx' => Excel::download(new AccountsExport, $filename . '.xlsx'),
            'csv'  => Excel::download(new AccountsExport, $filename . '.csv', \Maatwebsite\Excel\Excel::CSV),
            'pdf'  => Excel::download(new AccountsExport, $filename . '.pdf', \Maatwebsite\Excel\Excel::DOMPDF),
            default => back()->with('error', 'Format not supported'),
        };
    }

    public function create()
    {
        $roles = Role::whereIn('type', ['admin', 'user'])->get();
        return view('dashboard.accounts.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $rules = Account::validationRules();
        $rules['specialty'] = ['nullable', 'string', 'max:255'];
        $data = $request->validate($rules);

        $account = Account::create(collect($data)
            ->only(['name', 'email', 'phone_number', 'role_id'])
            ->toArray());

        if (!empty($data['specialty'])) {
            $account->profile()->create([
                'specialty' => $data['specialty'],
            ]);
        }

        return redirect()->route('dashboard.accounts.index')->with('success', __('account_created'));
    }

    public function edit(Account $account)
    {
        $roles = Role::whereIn('type', ['admin', 'user'])->get();
        return view('dashboard.accounts.edit', compact('account', 'roles'));
    }

    public function update(Request $request, Account $account)
    {
        $rules = Account::validationRules();
        $rules['email'] = ['required', 'string', 'email', 'unique:accounts,email,' . $account->id, 'max:254'];
        $rules['specialty'] = ['nullable', 'string', 'max:255'];
        $data = $request->validate($rules);

        $account->update(collect($data)
            ->only(['name', 'email', 'phone_number', 'role_id'])
            ->toArray());

        $account->profile()->updateOrCreate(
            ['account_id' => $account->id],
            ['specialty' => $data['specialty'] ?? null]
        );

        return redirect()->route('dashboard.accounts.index')->with('success', __('account_updated'));
    }

    public function show(Account $account)
    {
        $account->load(['role', 'profile']);
        return view('dashboard.accounts.show', compact('account'));
    }

    public function destroy(Account $account)
    {
        if ($account->forms()->exists() || $account->responses()->exists()) {
            return redirect()
                ->route('dashboard.accounts.index')
                ->with('error', 'This account cannot be deleted because it is already used by forms or submissions.');
        }

        $account->delete();
        return redirect()->route('dashboard.accounts.index')->with('success', __('account_deleted'));
    }
}
