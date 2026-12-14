@extends('errors.layout')

@section('title', '429')

@section('content')
    <div class="error-code">429</div>
    <h2 class="error-title">Too Many Requests</h2>
    <p class="error-message">You have sent too many requests in a given amount of time. Please wait a moment before trying again.</p>
    <div class="error-actions">
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary"><i class="fa fa-redo me-2"></i>Try Again</a>
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
