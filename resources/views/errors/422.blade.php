@extends('errors.layout')

@section('title', '422')

@section('content')
    <div class="error-code">422</div>
    <h2 class="error-title">Validation Error</h2>
    <p class="error-message">The data provided was invalid. Please go back and correct the highlighted errors.</p>
    <div class="error-actions">
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary"><i class="fa fa-redo me-2"></i>Try Again</a>
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
