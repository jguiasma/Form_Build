@extends('dashboard.layouts.app')

@section('title', 'Field Details')
@section('page-title', 'Field Details')

@section('content')

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-ui-checks me-2"></i>Field Information</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('dashboard.form-fields.edit', $formField->id) }}" class="btn btn-warning btn-sm">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </a>
                    <a href="{{ route('dashboard.form-fields.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="200" class="text-muted">ID</th>
                        <td>{{ $formField->id }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Label</th>
                        <td>{{ $formField->label }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Type</th>
                        <td><span class="badge bg-primary">{{ $formField->type }}</span></td>
                    </tr>
                    <tr>
                        <th class="text-muted">Placeholder</th>
                        <td>{{ $formField->placeholder ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Description</th>
                        <td>{{ $formField->description ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th class="text-muted">Required</th>
                        <td>
                            @if($formField->is_required)
                                <span class="badge bg-danger">Required</span>
                            @else
                                <span class="badge bg-secondary">Optional</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Palette Status</th>
                        <td>
                            <div class="form-check form-switch">
                                <input
                                    class="form-check-input toggle-field-status"
                                    type="checkbox"
                                    data-id="{{ $formField->id }}"
                                    {{ $formField->is_palette_component ? 'checked' : '' }}
                                    style="cursor:pointer; width:40px; height:20px;"
                                >
                                <label class="form-check-label ms-2" id="status-label">
                                    @if($formField->is_palette_component)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </label>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th class="text-muted">Created At</th>
                        <td>{{ $formField->created_at->format('d M Y, H:i') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $(document).on('change', '.toggle-field-status', function() {
        const id = $(this).data('id');
        const isChecked = $(this).is(':checked');
        const checkbox = $(this);

        $.ajax({
            url: `/dashboard/form-fields/${id}/toggle`,
            method: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function() {
                $('#status-label').html(isChecked
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Inactive</span>'
                );
            },
            error: function() {
                checkbox.prop('checked', !isChecked);
            }
        });
    });
</script>
@endpush
