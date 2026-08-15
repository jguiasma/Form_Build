@extends('dashboard.layouts.app')

@section('title', 'Add AI Model')
@section('page-title', 'Add AI Model')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span><i class="bi bi-plus-lg me-2"></i>New AI Model Config</span>
            <div class="small text-muted mt-1">Add a provider model used by the form generator priority chain.</div>
        </div>

        <a href="{{ route('dashboard.ai-models.index') }}" class="btn-icon info" title="Back">
            <i class="bi bi-arrow-left"></i>
        </a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('dashboard.ai-models.store') }}">
            @csrf

            @include('dashboard.ai-models.form', ['aiModel' => null])

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('dashboard.ai-models.index') }}" class="btn btn-light border">Cancel</a>
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i> Save Model
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
