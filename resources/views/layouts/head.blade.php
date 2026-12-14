<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="TechCompany sales and lead management">
<link rel="icon" href="{{ $settings->favicon_url ?? asset('assets/images/techcompany-icon.png') }}" type="image/png">
<title>@yield('title', 'Sales workspace') | {{ config('app.name') }}</title>
