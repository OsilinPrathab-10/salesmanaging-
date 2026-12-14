@extends('errors.layout')

@section('title', '500')

@section('content')
    <div class="error-code">500</div>
    <h2 class="error-title">Server Error</h2>
    <p class="error-message">Oops! Something went wrong on our end. Our team has been notified and is working to fix the issue.</p>
    <div class="error-actions">
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary"><i class="fa fa-redo me-2"></i>Try Again</a>
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
