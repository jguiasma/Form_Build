@extends('dashboard.layouts.app')

@section('title', 'Form Types')
@section('page-title', 'Form Types')

@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-grid-fill me-2"></i>All Form Types</span>
            <div class="small text-muted mt-1">Control which form behaviors are available for admins when creating forms.</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('dashboard.form-types.create') }}" class="btn-icon info" title="New Type">
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="form-types-table" class="table table-hover align-middle w-100 polished-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Behavior</th>
                        <th>Status</th>
                        <th>Created At</th>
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
const table = $('#form-types-table').DataTable({
    processing: true,
    serverSide: true,
    ajax: '{{ route('dashboard.form-types.datatable') }}',
    columns: [
        { data: 'id', render: data => `<span class="priority-pill">#${data}</span>` },
        { data: 'name', render: data => `<div class="entity-name">${data || '-'}</div>` },
        { data: 'slug_badge', orderable: false, searchable: false },
        { data: 'is_active', orderable: false, searchable: false },
        { data: 'created_at', render: data => {
            const d = new Date(data);
            return `<div class="fw-semibold">${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}</div><div class="small text-muted">${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}</div>`;
        }},
        { data: 'actions', orderable: false, searchable: false, className: 'text-end actions-cell' }
    ]
});

$(document).on('change', '.toggle-type-status', function () {
    const id = $(this).data('id');
    const cb = $(this);
    $.ajax({
        url: `/dashboard/form-types/${id}/toggle`,
        method: 'POST',
        data: { _token: '{{ csrf_token() }}' },
        error: () => cb.prop('checked', !cb.is(':checked'))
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

    .priority-pill {
        display: inline-flex;
        align-items: center;
        padding: .45rem .65rem;
        border-radius: 999px;
        background: #eef2ff;
        color: #4338ca;
        font-weight: 700;
        font-size: .75rem;
        line-height: 1;
        white-space: nowrap;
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
