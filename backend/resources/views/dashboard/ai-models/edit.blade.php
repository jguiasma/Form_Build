@extends('dashboard.layouts.app')

@section('title', 'Edit AI Model')
@section('page-title', 'Edit AI Model')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-pencil me-2"></i>Edit AI Model Config</span>
            <div class="small text-muted mt-1">Update provider settings, request limits, and monthly budget.</div>
        </div>

        <a href="{{ route('dashboard.ai-models.index') }}" class="btn-icon info" title="Back">
            <i class="bi bi-arrow-left"></i>
        </a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('dashboard.ai-models.update', $aiModel) }}">
            @csrf
            @method('PUT')

            @include('dashboard.ai-models.form', ['aiModel' => $aiModel])

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('dashboard.ai-models.index') }}" class="btn btn-light border">Cancel</a>
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i> Update Model
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
