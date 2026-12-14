<x-guest-layout>
    <x-slot name="title">Confirm Password</x-slot>

    <div class="auth-header">
        <div class="logo-img">LMS</div>
        <h4>Confirm Password</h4>
        <p>Please confirm your password to continue</p>
    </div>

    <div class="auth-body">
        <div class="mb-4 text-muted">
            This is a secure area of the application. Please confirm your password before continuing.
        </div>

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <!-- Password -->
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" 
                       name="password" required autocomplete="current-password">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">
                    Confirm
                </button>
            </div>
        </form>
    </div>
</x-guest-layout>
