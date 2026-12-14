@extends('errors.layout')

@section('title', '403')

@section('content')
    <div class="error-code">403</div>
    <h2 class="error-title">Access Denied</h2>
    <p class="error-message">You do not have permission to access this page or resource.</p>
    <div class="error-actions">
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="fa fa-home me-2"></i>Back to Dashboard</a>
    </div>
@endsection
