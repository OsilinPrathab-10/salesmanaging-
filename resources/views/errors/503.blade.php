@extends('errors.layout')

@section('title', '503')

@section('content')
    <div class="error-code">503</div>
    <h2 class="error-title">Service Unavailable</h2>
    <p class="error-message">The service is currently unavailable. We are likely performing maintenance. Please check back shortly.</p>
    <div class="error-actions">
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary"><i class="fa fa-redo me-2"></i>Try Again</a>
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
