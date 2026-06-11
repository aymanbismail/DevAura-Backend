<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .content {
            background: #ffffff;
            padding: 40px 30px;
            border-radius: 0 0 10px 10px;
        }
        .content p {
            font-size: 16px;
            margin-bottom: 20px;
            color: #333;
        }
        .button-container {
            text-align: center;
            margin: 35px 0;
        }
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff !important;
            padding: 15px 40px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            transition: opacity 0.3s ease;
        }
        .button:hover {
            opacity: 0.9;
        }
        .link-box {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            word-break: break-all;
        }
        .link-box p {
            margin: 5px 0;
            font-size: 14px;
            color: #666;
        }
        .link-box a {
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
        }
        .warning-box {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px 20px;
            margin: 25px 0;
            border-radius: 5px;
        }
        .warning-box p {
            margin: 0;
            font-size: 14px;
            color: #856404;
        }
        .warning-box strong {
            display: block;
            margin-bottom: 5px;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #999;
            font-size: 12px;
            border-top: 1px solid #e9ecef;
        }
        .divider {
            border: none;
            border-top: 1px solid #e9ecef;
            margin: 30px 0;
        }
        @media only screen and (max-width: 600px) {
            .header {
                padding: 30px 20px;
            }
            .content {
                padding: 30px 20px;
            }
            .header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🔐 Reset Your Password</h1>
        </div>

        <!-- Content -->
        <div class="content">
            <p>Hello <strong>{{ $user->name }}</strong>,</p>

            <p>We received a request to reset your password for your account. Click the button below to create a new password:</p>

            <!-- Reset Button -->
            <div class="button-container">
                <a href="{{ $resetUrl }}" class="button">Reset Password</a>
            </div>

            <!-- Alternative Link -->
            <div class="link-box">
                <p style="margin-bottom: 10px;"><strong>Or copy and paste this link:</strong></p>
                <a href="{{ $resetUrl }}">{{ $resetUrl }}</a>
            </div>

            <!-- Warning Box -->
            <div class="warning-box">
                <p>
                    <strong>⚠️ Important Security Notice:</strong>
                    This password reset link will expire in <strong>1 hour</strong> for your security. 
                    If you need a new link after this time, please request another password reset.
                </p>
            </div>

            <!-- Divider -->
            <hr class="divider">

            <!-- Security Notice -->
            <p style="font-size: 14px; color: #666;">
                <strong>Didn't request this?</strong><br>
                If you didn't request a password reset, you can safely ignore this email. 
                Your password will remain unchanged and your account is secure.
            </p>

            <p style="font-size: 14px; color: #666;">
                <strong>Security Tips:</strong>
            </p>
            <ul style="font-size: 14px; color: #666; margin-top: 10px; padding-left: 20px;">
                <li>Never share your password with anyone</li>
                <li>Use a strong, unique password</li>
                <li>Enable two-factor authentication if available</li>
            </ul>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>This is an automated email. Please do not reply to this message.</p>
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
        </div>
    </div>
</body>
</html>