<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FormField;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use App\Exports\FormFieldsExport;
use Maatwebsite\Excel\Facades\Excel;

class FormFieldController extends Controller
{
    public function index()
    {
        return view('dashboard.form-fields.index');
    }

    public function datatable()
    {
        $fields = FormField::whereIn('type', FormField::SIMPLE_TYPES)
            ->where('is_palette_component', true)
            ->select('form_fields.*');

        return DataTables::of($fields)
            ->addColumn('is_palette_component', fn($row) => '
                <div class="form-check form-switch d-flex justify-content-center">
                    <input
                        class="form-check-input toggle-field-status"
                        type="checkbox"
                        data-id="' . $row->id . '"
                        ' . ($row->is_palette_component ? 'checked' : '') . '
                        style="cursor:pointer; width:40px; height:20px;"
                    >
                </div>
            ')
            ->addColumn('actions', fn($row) => '
                <div class="d-flex gap-2">
                <a href="' . route('dashboard.form-fields.show', $row->id) . '" class="btn-icon info" title="View">
                    <i class="bi bi-eye"></i>
                </a>
                <a href="' . route('dashboard.form-fields.edit', $row->id) . '" class="btn-icon warning" title="Edit">
                    <i class="bi bi-pencil"></i>
                </a>
                <form action="' . route('dashboard.form-fields.destroy', $row->id) . '" method="POST" style="display:inline">
                    ' . csrf_field() . method_field('DELETE') . '
                    <button class="btn-icon danger" title="Delete" onclick="return confirm(\'Are you sure?\')">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
                </div>
            ')
            ->rawColumns(['is_palette_component', 'actions'])
            ->make(true);
    }
    public function create()
    {
        return view('dashboard.form-fields.create');
    }

    public function store(Request $request)
    {
        $rules = FormField::validationRules();
        $rules['step_id'] = 'nullable';

        $data = $request->validate($rules);
        $data['is_palette_component'] = true;
        $data['is_required']          = $request->boolean('is_required');
        $data['step_id']              = null;

        FormField::create($data);

        return redirect()->route('dashboard.form-fields.index')
            ->with('success', 'Field created successfully');
    }

    public function update(Request $request, FormField $formField)
    {
        $rules = FormField::validationRules();
        $rules['step_id'] = 'nullable';

        $data = $request->validate($rules);
        $data['is_required'] = $request->boolean('is_required');

        $formField->update($data);

        return redirect()->route('dashboard.form-fields.index')
            ->with('success', 'Field updated successfully');
    }

    public function edit(FormField $formField)
    {
        return view('dashboard.form-fields.edit', compact('formField'));
    }



    public function toggleStatus(FormField $formField)
    {
        $formField->update(['is_palette_component' => !$formField->is_palette_component]);
        return response()->json(['success' => true]);
    }

    public function show(FormField $formField)
    {
        return view('dashboard.form-fields.show', compact('formField'));
    }

    public function destroy(FormField $formField)
    {
        $formField->delete();
        return redirect()->route('dashboard.form-fields.index')->with('success', 'Field deleted successfully');
    }

    public function export(string $format)
    {
        $filename = 'form_fields_' . now()->format('Y_m_d_His');

        return match($format) {
            'xlsx' => Excel::download(new FormFieldsExport, $filename . '.xlsx'),
            'csv'  => Excel::download(new FormFieldsExport, $filename . '.csv', \Maatwebsite\Excel\Excel::CSV),
            'pdf'  => Excel::download(new FormFieldsExport, $filename . '.pdf', \Maatwebsite\Excel\Excel::DOMPDF),
            default => back()->with('error', 'Format not supported'),
        };
    }
}
