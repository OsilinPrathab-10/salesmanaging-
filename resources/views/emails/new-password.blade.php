<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Your New Password</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f7f6;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            background-color: #ffffff;
            margin: 0 auto;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            background-color: #4a90e2;
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .content {
            padding: 30px;
            line-height: 1.6;
            color: #333333;
        }

        .password-box {
            background-color: #f0f7ff;
            border: 1px dashed #4a90e2;
            padding: 15px;
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            color: #2c3e50;
            margin: 20px 0;
            letter-spacing: 2px;
        }

        .footer {
            background-color: #f8f9fa;
            color: #777777;
            padding: 20px;
            text-align: center;
            font-size: 12px;
        }

        .button {
            display: inline-block;
            padding: 12px 25px;
            background-color: #4a90e2;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Password Reset Successful</h1>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $user->name }}</strong>,</p>
            <p>We received a request to reset your password for your account on
                <strong>{{ config('app.name') }}</strong>.</p>
            <p>Your new temporary password is:</p>

            <div class="password-box">
                {{ $password }}
            </div>

            <p>For your security, please login and change this temporary password immediately.</p>

            <p>If you did not request this change, please contact our support team immediately.</p>

            <p>Regards,<br>Team {{ config('app.name') }}</p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </div>
    </div>
</body>

</html>