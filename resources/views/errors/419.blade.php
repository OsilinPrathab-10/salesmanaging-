@extends('errors.layout')

@section('title', '419')

@section('content')
    <div class="error-code">419</div>
    <h2 class="error-title">Session Expired</h2>
    <p class="error-message">Your session has expired due to inactivity. Please refresh the page or log in again to continue.</p>
    <div class="error-actions">
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary"><i class="fa fa-redo me-2"></i>Try Again</a>
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
