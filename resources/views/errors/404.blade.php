@extends('errors.layout')

@section('title', '404')

@section('content')
    <div class="error-code">404</div>
    <h2 class="error-title">Page Not Found</h2>
    <p class="error-message">The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.</p>
    <div class="error-actions">
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
