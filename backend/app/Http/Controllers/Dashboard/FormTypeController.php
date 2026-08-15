<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FormType;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class FormTypeController extends Controller
{
    public function index()
    {
        return view('dashboard.form-types.index');
    }

    public function datatable(Request $request)
    {
        $query = FormType::select('form_types.*')
            ->whereIn('slug', config('form_types.allowed_slugs', ['public']));

        return DataTables::of($query)
            ->addColumn('slug_badge', fn($row) => '
                <span class="badge bg-light text-dark border">' . e($row->slug) . '</span>
            ')
            ->addColumn('is_active', fn($row) => '
                <div class="form-check form-switch d-flex justify-content-center">
                    <input
                        class="form-check-input toggle-type-status"
                        type="checkbox"
                        data-id="' . $row->id . '"
                        ' . ($row->is_active ? 'checked' : '') . '
                        style="cursor:pointer; width:40px; height:20px;"
                    >
                </div>
            ')
            ->addColumn('actions', fn($row) => '
                <div class="d-flex gap-2">
                <a href="' . route('dashboard.form-types.show', $row->id) . '" class="btn-icon info" title="View">
                    <i class="bi bi-eye"></i>
                </a>
                <a href="' . route('dashboard.form-types.edit', $row->id) . '" class="btn-icon warning" title="Edit">
                    <i class="bi bi-pencil"></i>
                </a>
                <form action="' . route('dashboard.form-types.destroy', $row->id) . '" method="POST" style="display:inline">
                    ' . csrf_field() . method_field('DELETE') . '
                    <button class="btn-icon danger" title="Delete" onclick="return confirm(\'Delete this type?\')">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
                </div>
            ')
            ->rawColumns(['slug_badge', 'is_active', 'actions'])
            ->make(true);
    }

    public function create()
    {
        $availableTypes = $this->availableTypes();

        return view('dashboard.form-types.create', compact('availableTypes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(FormType::validationRules());
        $data['is_active'] = $request->boolean('is_active', true);

        FormType::create($data);

        return redirect()->route('dashboard.form-types.index')
            ->with('success', 'Form type created successfully');
    }

    public function show(FormType $formType)
    {
        $formType->load('forms');
        return view('dashboard.form-types.show', compact('formType'));
    }

    public function edit(FormType $formType)
    {
        $availableTypes = $this->availableTypes();

        return view('dashboard.form-types.edit', compact('formType', 'availableTypes'));
    }

    public function update(Request $request, FormType $formType)
    {
        $data = $request->validate(FormType::validationRules());
        $data['is_active'] = $request->boolean('is_active');

        $formType->update($data);

        return redirect()->route('dashboard.form-types.index')
            ->with('success', 'Form type updated successfully');
    }

    public function destroy(FormType $formType)
    {
        if ($formType->forms()->exists()) {
            return redirect()
                ->route('dashboard.form-types.index')
                ->with('error', 'This form type cannot be deleted because it is already used by forms.');
        }

        $formType->delete();
        return redirect()->route('dashboard.form-types.index')
            ->with('success', 'Form type deleted successfully');
    }

    public function toggleStatus(FormType $formType)
    {
        $formType->update(['is_active' => !$formType->is_active]);
        return response()->json(['success' => true]);
    }

    private function availableTypes(): array
    {
        $types = config('form_types.types', []);
        $allowedSlugs = config('form_types.allowed_slugs', ['public']);

        return collect($allowedSlugs)
            ->mapWithKeys(fn($slug) => [$slug => $types[$slug] ?? [
                'label' => ucfirst(str_replace('_', ' ', $slug)),
                'description' => null,
            ]])
            ->all();
    }
}
