<?php

namespace App\Exports;

use App\Models\FormField;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class FormFieldsExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return FormField::query()->get();
    }

    public function headings(): array
    {
        return ['#', 'Label', 'Type', 'Required', 'Active', 'Created At'];
    }

    public function map($row): array
    {
        return [
            $row->id,
            $row->label,
            $row->type,
            $row->is_required ? 'Yes' : 'No',
            $row->is_palette_component ? 'Active' : 'Inactive',
            $row->created_at->format('d/m/Y H:i'),
        ];
    }
}
