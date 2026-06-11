<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            padding: 20px;
        }
        .email-wrapper {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 30px;
            text-align: center;
            color: white;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .header p {
            font-size: 16px;
            opacity: 0.95;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
        }
        .greeting strong {
            color: #667eea;
        }
        .message {
            font-size: 15px;
            color: #555;
            line-height: 1.8;
            margin-bottom: 25px;
        }
        .code-container {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px dashed #667eea;
            border-radius: 12px;
            padding: 35px 20px;
            text-align: center;
            margin: 30px 0;
        }
        .code-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
        }
        .verification-code {
            font-size: 42px;
            font-weight: bold;
            color: #667eea;
            letter-spacing: 10px;
            font-family: 'Courier New', monospace;
            text-shadow: 2px 2px 4px rgba(102, 126, 234, 0.1);
        }
        .expiry-notice {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 16px 20px;
            margin: 25px 0;
            font-size: 14px;
            color: #856404;
            border-radius: 4px;
        }
        .expiry-notice strong {
            font-weight: 600;
        }
        .security-tip {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 16px 20px;
            margin: 25px 0;
            font-size: 14px;
            color: #0c5460;
            border-radius: 4px;
        }
        .footer {
            background: #f8f9fa;
            padding: 30px;
            text-align: center;
            border-top: 1px solid #e0e0e0;
        }
        .footer-brand {
            font-size: 18px;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 8px;
        }
        .footer-tagline {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        .footer-links {
            margin: 20px 0;
            font-size: 14px;
        }
        .footer-links a {
            color: #667eea;
            text-decoration: none;
            margin: 0 10px;
            transition: color 0.3s;
        }
        .footer-links a:hover {
            color: #764ba2;
        }
        .footer-copyright {
            margin-top: 20px;
            color: #999;
            font-size: 12px;
            line-height: 1.6;
        }
        .divider {
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            margin: 20px auto;
            border-radius: 2px;
        }
        @media only screen and (max-width: 600px) {
            body {
                padding: 10px;
            }
            .email-wrapper {
                border-radius: 8px;
            }
            .header {
                padding: 30px 20px;
            }
            .header h1 {
                font-size: 24px;
            }
            .content {
                padding: 30px 20px;
            }
            .verification-code {
                font-size: 32px;
                letter-spacing: 6px;
            }
            .code-container {
                padding: 25px 15px;
            }
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <!-- Header -->
        <div class="header">
            <h1>🎉 Welcome to DevAura!</h1>
            <p>Verify your email to get started</p>
        </div>
        
        <!-- Content -->
        <div class="content">
            <p class="greeting">Hello <strong>{{ $userName }}</strong>,</p>
            
            <p class="message">
                Thank you for registering with DevAura! We're excited to have you on board. 
                To complete your registration and access all our amazing features, please verify your email address using the code below.
            </p>
            
            <!-- Verification Code Box -->
            <div class="code-container">
                <p class="code-label">Your Verification Code</p>
                <div class="verification-code">{{ $verificationCode }}</div>
            </div>
            
            <p class="message">
                Simply enter this 6-digit code on the verification page to confirm your email address and activate your account.
            </p>
            
            <!-- Expiry Warning -->
            <div class="expiry-notice">
                ⚠️ <strong>Important:</strong> This verification code will expire in <strong>15 minutes</strong> for security reasons. Please verify your email as soon as possible.
            </div>
            
            <!-- Security Tip -->
            <div class="security-tip">
                🔒 <strong>Security Tip:</strong> Never share this code with anyone. DevAura will never ask for your verification code via phone or email.
            </div>
            
            <div class="divider"></div>
            
            <p class="message" style="font-size: 14px; color: #777;">
                If you didn't create an account with DevAura, you can safely ignore this email. No further action is required, and your email will not be used.
            </p>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-brand">DevAura</div>
            <div class="footer-tagline">Your gateway to learning and development resources</div>
            
            <div class="footer-links">
                <a href="#">Website</a> •
                <a href="#">Support</a> •
                <a href="#">Privacy Policy</a>
            </div>
            
            <div class="footer-copyright">
                © {{ date('Y') }} DevAura. All rights reserved.<br>
                This is an automated email, please do not reply directly to this message.
            </div>
        </div>
    </div>
</body>
</html>