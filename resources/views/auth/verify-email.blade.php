<x-guest-layout>
    <x-slot name="title">Verify Email</x-slot>

    <div class="auth-header">
        <div class="logo-img">LMS</div>
        <h4>Verify Your Email</h4>
        <p>Check your inbox for verification link</p>
    </div>

    <div class="auth-body">
        <div class="mb-4 text-muted">
            Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn't receive the email, we will gladly send you another.
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                A new verification link has been sent to the email address you provided during registration.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-primary">
                    Resend Verification Email
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-link text-decoration-none">
                    Log Out
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
