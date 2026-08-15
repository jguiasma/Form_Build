@extends('dashboard.layouts.app')

@section('title', 'Biometric Logs')
@section('page-title', 'Biometric Logs')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-shield-lock me-2"></i>Biometric Attempt Logs</span>
            <div class="small text-muted mt-1">Review face verification attempts, failed matches, blocked accounts, and suspicious IP activity.</div>
        </div>

        <span class="attempt-count">
            <i class="bi bi-activity me-1"></i>
            {{ number_format($logs->total()) }} attempts
        </span>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle biometric-logs-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Reason</th>
                        <th>Account</th>
                        <th>Form</th>
                        <th>Distance</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $log->created_at->format('Y-m-d') }}</div>
                                <div class="small text-muted">{{ $log->created_at->format('H:i') }}</div>
                            </td>
                            <td>
                                @if($log->status === 'success')
                                    <span class="status-pill success"><i class="bi bi-check-circle me-1"></i>Success</span>
                                @elseif($log->status === 'blocked')
                                    <span class="status-pill blocked"><i class="bi bi-lock-fill me-1"></i>Blocked</span>
                                @else
                                    <span class="status-pill failed"><i class="bi bi-exclamation-triangle me-1"></i>{{ ucfirst($log->status) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($log->reason)
                                    <span class="reason-pill" title="{{ $log->reason }}">
                                        {{ \Illuminate\Support\Str::limit($log->reason, 42) }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="account-name">{{ $log->account?->name ?? 'Unknown account' }}</div>
                                <div class="small text-muted">{{ $log->account?->email ?? '-' }}</div>
                            </td>
                            <td>
                                @if($log->form)
                                    <div class="form-name">{{ $log->form->title }}</div>
                                    <div class="small text-muted">Form #{{ $log->form->id }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($log->distance !== null)
                                    <span class="distance-pill">{{ number_format($log->distance, 4) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="ip-pill">{{ $log->ip_address ?? '-' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-shield-lock d-block fs-2 mb-2"></i>
                                No biometric attempts yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .biometric-logs-table th {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
        white-space: nowrap;
    }

    .attempt-count,
    .status-pill,
    .reason-pill,
    .distance-pill,
    .ip-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        font-weight: 700;
        font-size: .75rem;
        line-height: 1;
        white-space: nowrap;
    }

    .attempt-count {
        padding: .55rem .75rem;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }

    .status-pill {
        padding: .45rem .65rem;
    }

    .status-pill.success {
        background: #dcfce7;
        color: #15803d;
    }

    .status-pill.failed {
        background: #fef3c7;
        color: #b45309;
    }

    .status-pill.blocked {
        background: #fee2e2;
        color: #b91c1c;
    }

    .reason-pill {
        max-width: 240px;
        padding: .45rem .65rem;
        background: #f8fafc;
        color: #475569;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .distance-pill {
        padding: .45rem .65rem;
        background: #ecfeff;
        color: #0e7490;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    }

    .ip-pill {
        padding: .45rem .65rem;
        background: #eef2ff;
        color: #4338ca;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    }

    .account-name,
    .form-name {
        max-width: 240px;
        font-weight: 700;
        color: #0f172a;
        overflow-wrap: anywhere;
    }

    .card-body nav svg {
        width: 1rem;
        height: 1rem;
    }

    .card-body nav .pagination {
        margin-bottom: 0;
        align-items: center;
    }

    .card-body nav .page-link {
        min-width: 2.25rem;
        min-height: 2.25rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: .35rem .65rem;
        line-height: 1;
    }
</style>
@endpush
