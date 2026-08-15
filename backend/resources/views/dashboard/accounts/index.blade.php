@extends('dashboard.layouts.app')

@section('title', 'Accounts')
@section('page-title', 'Accounts')

@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-people-fill me-2"></i>All Accounts</span>
            <div class="small text-muted mt-1">Manage admins, users, contact details, and access roles.</div>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn-icon info dropdown-toggle" type="button" data-bs-toggle="dropdown" title="Export">
                    <i class="bi bi-download"></i>
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard.accounts.export', 'xlsx') }}">
                            <i class="bi bi-file-earmark-excel me-2 text-success"></i> Excel (.xlsx)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard.accounts.export', 'csv') }}">
                            <i class="bi bi-filetype-csv me-2 text-primary"></i> CSV
                        </a>
                    </li>
                </ul>
            </div>
            <a href="{{ route('dashboard.accounts.create') }}" class="btn-icon info" title="New Account">
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="accounts-table" class="table table-hover align-middle w-100 polished-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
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
    $('#accounts-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('dashboard.accounts.datatable') }}',
        columns: [
            { data: 'id', render: data => `<span class="priority-pill">#${data}</span>` },
            { data: 'name', render: data => `<div class="account-name">${data || 'Unknown account'}</div>` },
            { data: 'email', render: data => `<span class="email-pill">${data || '-'}</span>` },
            { data: 'phone_number', defaultContent: '-', render: data => data ? `<span class="phone-text">${data}</span>` : '<span class="text-muted">-</span>' },
            { data: 'role', render: data => `<span class="role-pill">${data || '-'}</span>` },
            { data: 'created_at', render: function(data, type, row) {
                if (type === 'display' || type === 'filter') {
                    const date = new Date(data);
                    const day = String(date.getDate()).padStart(2, '0');
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const year = date.getFullYear();
                    const hour = String(date.getHours()).padStart(2, '0');
                    const minute = String(date.getMinutes()).padStart(2, '0');
                    return `<div class="fw-semibold">${year}-${month}-${day}</div><div class="small text-muted">${hour}:${minute}</div>`;
                }
                return data;
            } },
            { data: 'actions', orderable: false, searchable: false, className: 'text-end actions-cell' }
        ]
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
    .email-pill,
    .role-pill {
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

    .email-pill {
        max-width: 260px;
        padding: .45rem .7rem;
        background: #f8fafc;
        color: #475569;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .role-pill {
        padding: .45rem .7rem;
        background: #ecfeff;
        color: #0e7490;
        text-transform: capitalize;
    }

    .account-name {
        max-width: 240px;
        font-weight: 700;
        color: #0f172a;
        overflow-wrap: anywhere;
    }

    .phone-text {
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
    }

    .actions-cell .btn,
    .actions-cell .btn-icon {
        margin-left: .25rem;
    }
</style>
@endpush
