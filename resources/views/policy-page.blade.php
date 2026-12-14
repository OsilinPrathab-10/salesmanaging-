<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $page->meta_description }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page->title }} | {{ config('app.name') }}</title>

    <!-- Cuba Template CSS -->
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/fontawesome.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/icofont.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/themify.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/flag-icon.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/feather-icon.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/bootstrap.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/style.css') }}">
    <link id="color" rel="stylesheet" href="{{ asset('assets/css/color-1.css') }}" media="screen">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/responsive.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/css/techcompany.css') }}">
    <style>
        .policy-page-wrapper {
            min-height: 100vh;
            background: linear-gradient(135deg, #176446 0%, #153e2f 100%);
            padding: 40px 0;
        }

        .policy-content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .policy-header {
            background: linear-gradient(135deg, #176446 0%, #153e2f 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .policy-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: white;
        }

        .policy-header .last-updated {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .policy-body {
            padding: 50px;
        }

        .policy-body h2 {
            color: #176446;
            font-size: 1.8rem;
            margin-top: 40px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .policy-body h3 {
            color: #153e2f;
            font-size: 1.4rem;
            margin-top: 30px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .policy-body p {
            color: #555;
            line-height: 1.8;
            margin-bottom: 20px;
            text-align: justify;
        }

        .policy-body ul,
        .policy-body ol {
            margin-left: 30px;
            margin-bottom: 20px;
        }

        .policy-body li {
            color: #555;
            line-height: 1.8;
            margin-bottom: 10px;
        }

        .policy-body strong {
            color: #333;
            font-weight: 600;
        }

        .policy-body a {
            color: #176446;
            text-decoration: none;
            font-weight: 500;
        }

        .policy-body a:hover {
            text-decoration: underline;
        }

        .policy-body code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            color: #176446;
            font-family: 'Courier New', monospace;
        }

        .policy-footer {
            background: #f2f5f2;
            padding: 30px;
            text-align: center;
            border-top: 1px solid #dbe5dd;
        }

        .back-to-home {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 30px;
            background: linear-gradient(135deg, #176446 0%, #153e2f 100%);
            color: white;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: transform 0.3s;
        }

        .back-to-home:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        @media (max-width: 768px) {
            .policy-header h1 {
                font-size: 2rem;
            }

            .policy-body {
                padding: 30px 20px;
            }

            .policy-body h2 {
                font-size: 1.5rem;
            }

            .policy-body h3 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>

<body class="tc-standalone">
    <div class="policy-page-wrapper">
        <div class="container">
            <div class="policy-content-card">
                <div class="policy-header">
                    <h1>{{ $page->title }}</h1>
                    <p class="last-updated">
                        <i data-feather="clock" style="width: 16px; height: 16px;"></i>
                        Last Updated: {{ $page->updated_at->format('F d, Y') }}
                    </p>
                </div>

                <div class="policy-body">
                    {!! $page->content !!}
                </div>

                <div class="policy-footer">
                    <p class="mb-0">&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
                    <a href="{{ url('/') }}" class="back-to-home">
                        <i data-feather="home" style="width: 16px; height: 16px;"></i> Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Cuba Template JS -->
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('assets/js/icons/feather-icon/feather-icon.js') }}"></script>
    <script>
        // Initialize Feather Icons
        feather.replace();
    </script>
</body>

</html>