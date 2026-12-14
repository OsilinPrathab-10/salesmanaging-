<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/images/techcompany-icon.png') }}" type="image/png">
    <title>{{ $title ?? 'Account' }} | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/vendors/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/techcompany.css') }}">
</head>
<body class="tc-auth">
    @include('layouts.loader')
    <div class="tc-auth-shell">
        <aside class="tc-auth-brand">
            <a href="{{ route('login') }}" class="tc-brand">
                <span class="tc-brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                <span>{{ config('app.name') }}</span>
            </a>
            <div>
                <h2>Sales workspace</h2>
                <p>Manage leads, sales activity, and customer follow-ups in one place.</p>
            </div>
            <div class="tc-auth-rhythm" aria-hidden="true">
                <span style="--bar-height: 24%"></span><span style="--bar-height: 38%"></span>
                <span style="--bar-height: 50%"></span><span style="--bar-height: 68%"></span>
                <span style="--bar-height: 95%"></span>
            </div>
        </aside>
        <main class="tc-auth-main">
            <section class="auth-card">
                {{ $slot }}
            </section>
        </main>
    </div>
    <script src="{{ asset('assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
