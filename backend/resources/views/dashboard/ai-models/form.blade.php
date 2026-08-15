@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="ai-form-section">
    <div class="ai-form-section-header">
        <div>
            <h6>Provider</h6>
            <p>Choose where requests are sent and which model identifier to use.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Provider <span class="text-danger">*</span></label>
            <select name="provider" class="form-select @error('provider') is-invalid @enderror" required>
                @foreach(['github_models', 'openai', 'gemini', 'anthropic'] as $provider)
                    <option value="{{ $provider }}" @selected(old('provider', $aiModel->provider ?? '') === $provider)>
                        {{ str_replace('_', ' ', $provider) }}
                    </option>
                @endforeach
            </select>
            @error('provider')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6 mb-3">
            <label class="form-label fw-semibold">Model Name <span class="text-danger">*</span></label>
            <input
                type="text"
                name="model_name"
                value="{{ old('model_name', $aiModel->model_name ?? '') }}"
                class="form-control @error('model_name') is-invalid @enderror"
                placeholder="openai/gpt-4.1"
                required
            >
            <small class="text-muted">Use the exact model id required by the selected provider.</small>
            @error('model_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-0">
        <label class="form-label fw-semibold">API Key {{ $aiModel ? '' : '*' }}</label>
        <input
            type="password"
            name="api_key"
            class="form-control @error('api_key') is-invalid @enderror"
            placeholder="{{ $aiModel ? 'Leave empty to keep current key' : 'Paste API key' }}"
            {{ $aiModel ? '' : 'required' }}
        >
        <small class="text-muted">The key is encrypted in the database. Leave empty while editing to keep the existing key.</small>
        @error('api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="ai-form-section">
    <div class="ai-form-section-header">
        <div>
            <h6>Routing And Limits</h6>
            <p>Priority controls failover order. Budget is an internal monthly app limit.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
            <input
                type="number"
                name="priority"
                value="{{ old('priority', $aiModel->priority ?? 1) }}"
                min="1"
                class="form-control @error('priority') is-invalid @enderror"
                required
            >
            <small class="text-muted">Lower number is tried first.</small>
            @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Limit Per 1 Request</label>
            <input
                type="number"
                name="max_tokens"
                value="{{ old('max_tokens', $aiModel->max_tokens ?? 4000) }}"
                min="100"
                max="20000"
                class="form-control @error('max_tokens') is-invalid @enderror"
            >
            <small class="text-muted">Maximum AI output tokens for one generation.</small>
            @error('max_tokens')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4 mb-3">
            <label class="form-label fw-semibold">Monthly App Token Budget</label>
            <input
                type="number"
                name="monthly_token_budget"
                value="{{ old('monthly_token_budget', $aiModel->monthly_token_budget ?? '') }}"
                min="1"
                class="form-control @error('monthly_token_budget') is-invalid @enderror"
                placeholder="No limit"
            >
            <small class="text-muted">Blank means no app-side monthly limit.</small>
            @error('monthly_token_budget')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="ai-form-section mb-0">
    <div class="d-flex justify-content-between align-items-center gap-3">
        <div>
            <h6 class="mb-1">Availability</h6>
            <p class="mb-0 text-muted small">Inactive models are skipped by the generator.</p>
        </div>

        <div class="form-check form-switch m-0">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                id="is_active"
                class="form-check-input"
                @checked(old('is_active', $aiModel->is_active ?? true))
            >
            <label class="form-check-label fw-semibold" for="is_active">Active</label>
        </div>
    </div>
</div>

@push('styles')
<style>
    .ai-form-section {
        padding: 1.1rem;
        margin-bottom: 1rem;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
    }

    .ai-form-section-header {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
        padding-bottom: .75rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .ai-form-section h6 {
        margin: 0;
        font-weight: 800;
        color: #0f172a;
    }

    .ai-form-section p {
        margin: .25rem 0 0;
        color: #64748b;
        font-size: .82rem;
    }
</style>
@endpush
