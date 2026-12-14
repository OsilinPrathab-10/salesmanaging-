@extends('errors.layout')

@section('title', '401')

@section('content')
    <div class="error-code">401</div>
    <h2 class="error-title">Unauthorized</h2>
    <p class="error-message">You are not authorized to access this resource. Please log in with appropriate credentials.</p>
    <div class="error-actions">
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary"><i class="fa fa-redo me-2"></i>Try Again</a>
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
