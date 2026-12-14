<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.head')
    @include('layouts.css')
    @stack('styles')
</head>
<body class="tc-admin">
    @include('layouts.loader')
    <a class="visually-hidden-focusable tc-skip-link" href="#main-content">Skip to content</a>

    <div class="tc-shell" id="pageWrapper">
        @include('layouts.sidebar')
        <div class="tc-workspace">
            @include('layouts.header')
            <main class="page-body tc-content" id="main-content" tabindex="-1">
                @yield('main_content')
            </main>
            @include('layouts.footer')
        </div>
    </div>

    @yield('offcanvas')
    @include('layouts.scripts')
    @stack('scripts')
</body>
</html>
