@extends('errors.layout')

@section('title', '400')

@section('content')
    <div class="error-code">400</div>
    <h2 class="error-title">Bad Request</h2>
    <p class="error-message">The server cannot process the request due to an apparent client error. Please check your input and try again.</p>
    <div class="error-actions">
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
