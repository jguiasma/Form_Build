@extends('dashboard.layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
@php
    $aiBudgetPercent = $stats['ai_monthly_token_budget'] > 0
        ? min(100, round(($stats['ai_monthly_tokens_used'] / $stats['ai_monthly_token_budget']) * 100))
        : 0;
@endphp

<div class="dashboard-section">
    <div class="section-title">
        <div>
            <h2>Overview</h2>
            <p>Main platform numbers for the current workspace.</p>
        </div>
    </div>

    <div class="metric-grid">
        <div class="metric-card">
            <span class="metric-icon"><i class="bi bi-people-fill"></i></span>
            <span class="metric-label">Accounts</span>
            <strong>{{ number_format($stats['accounts']) }}</strong>
            <small>{{ number_format($stats['admin_accounts']) }} admins · {{ number_format($stats['user_accounts']) }} users</small>
        </div>

        <div class="metric-card">
            <span class="metric-icon"><i class="bi bi-file-earmark-text-fill"></i></span>
            <span class="metric-label">Forms</span>
            <strong>{{ number_format($stats['forms']) }}</strong>
            <small>{{ number_format($stats['published_forms']) }} published · {{ number_format($stats['draft_forms']) }} drafts</small>
        </div>

        <div class="metric-card">
            <span class="metric-icon"><i class="bi bi-inbox-fill"></i></span>
            <span class="metric-label">Responses</span>
            <strong>{{ number_format($stats['responses']) }}</strong>
            <small>{{ number_format($stats['completed_responses']) }} completed · {{ number_format($stats['incomplete_responses']) }} incomplete</small>
        </div>

        <div class="metric-card">
            <span class="metric-icon"><i class="bi bi-check2-circle"></i></span>
            <span class="metric-label">Completion Rate</span>
            <strong>{{ $stats['completion_rate'] }}%</strong>
            <small>Completed responses / total responses</small>
        </div>
    </div>
</div>

<div class="row g-4 dashboard-section">
    <div class="col-lg-6">
        <div class="simple-card">
            <div class="simple-card-header">
                <div>
                    <h3>Security</h3>
                    <p>Biometric verification activity.</p>
                </div>
            </div>

            <div class="stat-list">
                <div><span>Biometric accounts</span><strong>{{ number_format($stats['biometric_accounts']) }}</strong></div>
                <div><span>Attempts today</span><strong>{{ number_format($stats['biometric_today']) }}</strong></div>
                <div><span>Success rate</span><strong>{{ $stats['biometric_success_rate'] }}%</strong></div>
                <div><span>Blocked attempts</span><strong>{{ number_format($stats['biometric_blocked']) }}</strong></div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="simple-card">
            <div class="simple-card-header">
                <div>
                    <h3>AI Models</h3>
                    <p>Monthly usage and configured models.</p>
                </div>
            </div>

            <div class="stat-list">
                <div><span>Active models</span><strong>{{ number_format($stats['active_ai_models']) }} / {{ number_format($stats['ai_models']) }}</strong></div>
                <div>
                    <span>Monthly tokens</span>
                    <strong>
                        @if($stats['ai_monthly_token_budget'] > 0)
                            {{ number_format($stats['ai_monthly_tokens_used']) }} / {{ number_format($stats['ai_monthly_token_budget']) }}
                        @else
                            {{ number_format($stats['ai_monthly_tokens_used']) }}
                        @endif
                    </strong>
                </div>
                <div>
                    <span>Remaining budget</span>
                    <strong>{{ $stats['ai_budget_remaining'] !== null ? number_format($stats['ai_budget_remaining']) : 'No limit' }}</strong>
                </div>
            </div>

            @if($stats['ai_monthly_token_budget'] > 0)
                <div class="progress simple-progress">
                    <div class="progress-bar {{ $aiBudgetPercent >= 90 ? 'bg-danger' : ($aiBudgetPercent >= 70 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $aiBudgetPercent }}%"></div>
                </div>
                <div class="small text-muted mt-2">{{ $aiBudgetPercent }}% of monthly budget used</div>
            @endif
        </div>
    </div>
</div>

<div class="row g-4 dashboard-section">
    <div class="col-xl-6">
        <div class="simple-card">
            <div class="simple-card-header">
                <div>
                    <h3>Biometric Attempts</h3>
                    <p>Success, failed, and blocked verification attempts.</p>
                </div>
            </div>
            <div class="chart-box">
                <canvas id="biometricStatusChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="simple-card">
            <div class="simple-card-header">
                <div>
                    <h3>Recent Biometric Logs</h3>
                    <p>Latest face verification attempts.</p>
                </div>
            </div>

            <div class="activity-list">
                @forelse($recentBiometricLogs as $log)
                    <div class="activity-row">
                        <div>
                            <strong>{{ $log->account?->email ?? 'Unknown account' }}</strong>
                            <span>{{ $log->form?->title ?? '-' }} · {{ $log->ip_address ?? '-' }}</span>
                        </div>
                        <span class="status-pill {{ $log->status === 'success' ? 'success' : ($log->status === 'blocked' ? 'danger' : 'warning') }}">
                            {{ ucfirst($log->status) }}
                        </span>
                    </div>
                @empty
                    <div class="empty-state">No biometric activity yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .dashboard-section {
        margin-bottom: 1.5rem;
    }

    .section-title {
        display: flex;
        align-items: end;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .section-title h2,
    .simple-card-header h3 {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        color: #0f172a;
    }

    .section-title p,
    .simple-card-header p {
        margin: .2rem 0 0;
        color: #64748b;
        font-size: .85rem;
        font-weight: 500;
    }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    .metric-card,
    .simple-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    }

    .metric-card {
        padding: 1rem;
    }

    .metric-icon {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #eff6ff;
        color: #2563eb;
        margin-bottom: .8rem;
    }

    .metric-label {
        display: block;
        color: #64748b;
        font-size: .72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .metric-card strong {
        display: block;
        color: #0f172a;
        font-size: 1.7rem;
        line-height: 1.1;
        font-weight: 800;
    }

    .metric-card small {
        display: block;
        margin-top: .35rem;
        color: #64748b;
        font-weight: 600;
    }

    .simple-card {
        padding: 1rem;
        height: 100%;
    }

    .simple-card-header {
        padding-bottom: .8rem;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: .8rem;
    }

    .stat-list {
        display: grid;
        gap: .65rem;
    }

    .stat-list div,
    .activity-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .stat-list div {
        padding: .65rem .75rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    .stat-list span {
        color: #64748b;
        font-weight: 700;
        font-size: .85rem;
    }

    .stat-list strong {
        color: #0f172a;
        font-weight: 800;
    }

    .simple-progress {
        height: 7px;
        border-radius: 999px;
        margin-top: 1rem;
    }

    .activity-list {
        display: grid;
        gap: .25rem;
    }

    .activity-row {
        padding: .75rem 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .activity-row:last-child {
        border-bottom: 0;
    }

    .activity-row strong {
        display: block;
        color: #0f172a;
        font-size: .9rem;
        font-weight: 800;
    }

    .activity-row span:not(.status-pill) {
        display: block;
        color: #64748b;
        font-size: .78rem;
        font-weight: 600;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: .45rem .65rem;
        font-weight: 800;
        font-size: .72rem;
        line-height: 1;
        white-space: nowrap;
    }

    .status-pill.success {
        background: #dcfce7;
        color: #15803d;
    }

    .status-pill.warning {
        background: #fef3c7;
        color: #b45309;
    }

    .status-pill.danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .empty-state {
        padding: 1.5rem;
        text-align: center;
        color: #94a3b8;
        font-weight: 700;
    }

    .chart-box {
        position: relative;
        height: 260px;
    }

    @media (max-width: 1200px) {
        .metric-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .metric-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const chartTextColor = '#64748b';
    const baseChartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: chartTextColor,
                    boxWidth: 10,
                    boxHeight: 10,
                    usePointStyle: true,
                    font: {
                        weight: 700
                    }
                }
            }
        }
    };

    new Chart(document.getElementById('biometricStatusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Success', 'Failed', 'Blocked'],
            datasets: [{
                data: [
                    {{ (int) $stats['biometric_success'] }},
                    {{ max(0, (int) $stats['biometric_failed'] - (int) $stats['biometric_blocked']) }},
                    {{ (int) $stats['biometric_blocked'] }}
                ],
                backgroundColor: ['#16a34a', '#f59e0b', '#dc2626'],
                borderWidth: 0
            }]
        },
        options: {
            ...baseChartOptions,
            cutout: '68%'
        }
    });
</script>
@endpush
