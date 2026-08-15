@extends('dashboard.layouts.app')

@section('title', 'Form Fields')
@section('page-title', 'Form Fields')

@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-ui-checks me-2"></i>Palette Components</span>
            <div class="small text-muted mt-1">Manage reusable fields that admins can drag into form schemas.</div>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn-icon info dropdown-toggle" type="button" data-bs-toggle="dropdown" title="Export">
                    <i class="bi bi-download"></i>
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard.form-fields.export', 'xlsx') }}">
                            <i class="bi bi-file-earmark-excel me-2 text-success"></i> Excel (.xlsx)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard.form-fields.export', 'csv') }}">
                            <i class="bi bi-filetype-csv me-2 text-primary"></i> CSV
                        </a>
                    </li>
                </ul>
            </div>
        <a href="{{ route('dashboard.form-fields.create') }}" class="btn-icon info" title="New Field">
            <i class="bi bi-plus-lg"></i>
        </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="fields-table" class="table table-hover align-middle w-100 polished-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Label</th>
                        <th>Type</th>
                        <th>Active</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $('#fields-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('dashboard.form-fields.datatable') }}',
        columns: [
            { data: 'id', render: data => `<span class="priority-pill">#${data}</span>` },
            { data: 'label', render: data => `<div class="entity-name">${data || '-'}</div>` },
            { data: 'type', render: data => `<span class="provider-pill">${data || '-'}</span>` },
            { data: 'is_palette_component', orderable: false, searchable: false },
            { data: 'actions', orderable: false, searchable: false, className: 'text-end actions-cell' }
        ]
    });

    // Toggle is_palette_component
    $(document).on('change', '.toggle-field-status', function() {
        const id = $(this).data('id');
        const checkbox = $(this);

        $.ajax({
            url: `/dashboard/form-fields/${id}/toggle`,
            method: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            error: function() {
                checkbox.prop('checked', !checkbox.prop('checked'));
            }
        });
    });
</script>
@endpush

@push('styles')
<style>
    .polished-table th {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
        white-space: nowrap;
    }

    .priority-pill,
    .provider-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        font-weight: 700;
        font-size: .75rem;
        line-height: 1;
        white-space: nowrap;
    }

    .priority-pill {
        padding: .45rem .65rem;
        background: #eef2ff;
        color: #4338ca;
    }

    .provider-pill {
        padding: .45rem .7rem;
        background: #f1f5f9;
        color: #334155;
        text-transform: capitalize;
    }

    .entity-name {
        max-width: 280px;
        font-weight: 700;
        color: #0f172a;
        overflow-wrap: anywhere;
    }

    .actions-cell .btn,
    .actions-cell .btn-icon {
        margin-left: .25rem;
    }
</style>
@endpush
