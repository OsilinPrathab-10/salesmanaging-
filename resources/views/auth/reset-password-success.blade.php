<x-guest-layout>
    <x-slot name="title">Password Reset Successful</x-slot>

    <div class="auth-header">
        <div class="logo-img">LMS</div>
        <h4>Password Reset Successful!</h4>
        <p>Your password has been reset successfully</p>
    </div>

    <div class="auth-body">
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>{{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="text-center mb-4">
            <div class="success-icon mb-3">
                <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
            </div>
            <p class="text-muted">You can now login with your new password.</p>
        </div>

        <div class="d-grid gap-2">
            <a href="{{ route('login') }}" class="btn btn-primary btn-lg">
                Go to Login
            </a>
        </div>
    </div>
</x-guest-layout>
