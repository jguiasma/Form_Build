@extends('dashboard.layouts.app')

@section('title', 'AI Models')
@section('page-title', 'AI Models')

@section('content')
@php
    $currentMonth = now()->format('Y-m');
@endphp

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-cpu me-2"></i>AI Model Configs</span>
            <div class="small text-muted mt-1">Models are tried by priority. If one fails or reaches its budget, the next active model is used.</div>
        </div>

        <a href="{{ route('dashboard.ai-models.create') }}" class="btn-icon info" title="Add Model">
            <i class="bi bi-plus-lg"></i>
        </a>
    </div>

    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle ai-models-table">
                <thead>
                    <tr>
                        <th>Priority</th>
                        <th>Provider</th>
                        <th>Model</th>
                        <th>Active</th>
                        <th>Limit Per 1 Request</th>
                        <th>Monthly Usage</th>
                        <th>Last Success</th>
                        <th>Last Error</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($configs as $config)
                        <tr>
                            <td>
                                <span class="priority-pill">#{{ $config->priority }}</span>
                            </td>
                            <td>
                                <span class="provider-pill">{{ str_replace('_', ' ', $config->provider) }}</span>
                            </td>
                            <td>
                                <div class="model-name">{{ $config->model_name }}</div>
                                <div class="small text-muted">Temperature fixed at 0.3</div>
                            </td>
                            <td>
                                @if($config->is_active)
                                    <span class="status-pill active"><i class="bi bi-check-circle me-1"></i>Active</span>
                                @else
                                    <span class="status-pill inactive"><i class="bi bi-pause-circle me-1"></i>Inactive</span>
                                @endif
                            </td>
                            <td>
                                <span class="token-limit">{{ number_format($config->max_tokens) }}</span>
                            </td>
                            @php
                                $tokensThisMonth = $config->token_usage_month === $currentMonth
                                    ? (int) $config->monthly_tokens_used
                                    : 0;
                                $budget = $config->monthly_token_budget;
                                $remaining = $budget ? max(0, $budget - $tokensThisMonth) : null;
                            @endphp
                            <td>
                                @if($budget)
                                    @php
                                        $usagePercent = $budget > 0 ? min(100, round(($tokensThisMonth / $budget) * 100)) : 0;
                                        $barClass = $usagePercent >= 90 ? 'bg-danger' : ($usagePercent >= 70 ? 'bg-warning' : 'bg-success');
                                    @endphp
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-semibold">{{ number_format($tokensThisMonth) }} / {{ number_format($budget) }}</span>
                                        <span class="badge {{ $usagePercent >= 90 ? 'bg-danger' : ($usagePercent >= 70 ? 'bg-warning text-dark' : 'bg-success') }}">
                                            {{ $usagePercent }}%
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div
                                            class="progress-bar {{ $barClass }}"
                                            role="progressbar"
                                            style="width: {{ $usagePercent }}%;"
                                            aria-valuenow="{{ $usagePercent }}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                        ></div>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        {{ number_format($remaining) }} tokens remaining this month
                                    </div>
                                @else
                                    <div class="fw-semibold">{{ number_format($tokensThisMonth) }} tokens</div>
                                    <span class="badge bg-light text-dark border">No monthly limit</span>
                                @endif
                            </td>
                            <td>
                                @if($config->last_success_at)
                                    <div class="fw-semibold">{{ $config->last_success_at->format('Y-m-d') }}</div>
                                    <div class="small text-muted">{{ $config->last_success_at->format('H:i') }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($config->last_error)
                                    <span class="error-pill" title="{{ $config->last_error }}">
                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        {{ \Illuminate\Support\Str::limit($config->last_error, 40) }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('dashboard.ai-models.edit', $config) }}" class="btn-icon warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form action="{{ route('dashboard.ai-models.destroy', $config) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-icon danger" title="Delete" onclick="return confirm('Delete this AI model config?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-cpu d-block fs-2 mb-2"></i>
                                No AI model configs yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .ai-models-table th {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
        white-space: nowrap;
    }

    .priority-pill,
    .provider-pill,
    .token-limit,
    .status-pill,
    .error-pill {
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

    .token-limit {
        padding: .45rem .65rem;
        background: #ecfeff;
        color: #0e7490;
    }

    .status-pill {
        padding: .45rem .65rem;
    }

    .status-pill.active {
        background: #dcfce7;
        color: #15803d;
    }

    .status-pill.inactive {
        background: #fee2e2;
        color: #b91c1c;
    }

    .error-pill {
        max-width: 220px;
        padding: .45rem .65rem;
        background: #fef2f2;
        color: #b91c1c;
    }

    .model-name {
        max-width: 260px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
        font-size: .85rem;
        font-weight: 700;
        color: #0f172a;
        overflow-wrap: anywhere;
    }
</style>
@endpush
