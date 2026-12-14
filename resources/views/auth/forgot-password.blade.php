<x-guest-layout>
    <x-slot name="title">Forgot Password</x-slot>

    <div class="auth-header">
        <div class="logo-img">LMS</div>
        <h4>Forgot Password?</h4>
        <p>Enter your email to reset your password</p>
    </div>

    <div class="auth-body">
        <div class="mb-4 text-muted">
            No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.
        </div>

        <!-- Session Status -->
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <!-- Email Address -->
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" 
                       name="email" value="{{ old('email') }}" required autofocus>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-grid gap-2 mb-3">
                <button type="submit" class="btn btn-primary btn-lg">
                    Email Password Reset Link
                </button>
            </div>
        </form>
    </div>

    <div class="auth-footer">
        <p class="mb-0">
            Remember your password? 
            <a href="{{ route('login') }}" class="fw-bold text-decoration-none">Sign In</a>
        </p>
    </div>
</x-guest-layout>
