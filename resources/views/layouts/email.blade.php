<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $title ?? config('app.name') }}</title>

    <style>
        /* Reset styles */
        body, table, td, p, a {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Email wrapper */
        .email-wrapper {
            background-color: #ffffff;
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        /* Header */
        .email-header {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            padding: 48px 32px;
            text-align: center;
        }

        .logo {
            font-size: 28px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }

        .logo-sub {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 400;
        }

        /* Content */
        .email-content {
            padding: 48px 40px;
            background: #ffffff;
        }

        /* Typography */
        h1 {
            font-size: 28px;
            font-weight: 600;
            color: #1f2937;
            margin-top: 0;
            margin-bottom: 16px;
            line-height: 1.3;
        }

        h2 {
            font-size: 20px;
            font-weight: 600;
            color: #374151;
            margin-top: 32px;
            margin-bottom: 16px;
        }

        h3 {
            font-size: 18px;
            font-weight: 600;
            color: #4b5563;
            margin-top: 24px;
            margin-bottom: 12px;
        }

        p {
            font-size: 16px;
            line-height: 1.6;
            color: #4b5563;
            margin-bottom: 20px;
        }

        .text-muted {
            color: #6b7280;
            font-size: 14px;
        }

        .text-small {
            font-size: 13px;
            color: #9ca3af;
        }

        /* Button */
        .button {
            display: inline-block;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 32px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 16px;
            margin: 24px 0;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);
        }

        /* List styles */
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 24px 0;
        }

        .feature-list li {
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
            color: #4b5563;
            display: flex;
            align-items: center;
        }

        .feature-list li:last-child {
            border-bottom: none;
        }

        .feature-list li::before {
            content: "✓";
            color: #10b981;
            font-weight: bold;
            margin-right: 12px;
            font-size: 18px;
        }

        /* Divider */
        .divider {
            height: 1px;
            background: linear-gradient(to right, #e5e7eb, transparent);
            margin: 32px 0;
        }

        .divider-solid {
            height: 1px;
            background: #e5e7eb;
            margin: 24px 0;
        }

        /* Quote */
        .quote {
            background: #f3f4f6;
            border-left: 4px solid #6366f1;
            padding: 20px 24px;
            margin: 24px 0;
            border-radius: 12px;
            font-style: italic;
            color: #4b5563;
        }

        /* Info box */
        .info-box {
            background: #eff6ff;
            border-radius: 12px;
            padding: 20px 24px;
            margin: 24px 0;
            border: 1px solid #dbeafe;
        }

        .info-box p {
            margin: 0;
            color: #1e40af;
        }

        /* Warning box */
        .warning-box {
            background: #fffbeb;
            border-radius: 12px;
            padding: 20px 24px;
            margin: 24px 0;
            border: 1px solid #fde68a;
        }

        .warning-box p {
            margin: 0;
            color: #92400e;
        }

        /* Footer */
        .email-footer {
            background: #fafbfc;
            padding: 32px 40px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
        }

        .footer-text {
            font-size: 12px;
            color: #a0aec0;
            line-height: 1.5;
            margin-bottom: 8px;
        }

        .footer-links {
            margin-top: 16px;
        }

        .footer-links a {
            color: #6366f1;
            text-decoration: none;
            font-size: 13px;
            margin: 0 12px;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        /* Badge */
        .badge {
            display: inline-block;
            background: #e5e7eb;
            color: #4b5563;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 16px;
        }

        /* Responsive */
        @media only screen and (max-width: 600px) {
            .container {
                padding: 10px;
            }

            .email-content {
                padding: 32px 24px;
            }

            .email-footer {
                padding: 24px 24px;
            }

            .email-header {
                padding: 32px 24px;
            }

            h1 {
                font-size: 24px;
            }

            h2 {
                font-size: 18px;
            }

            p {
                font-size: 15px;
            }
        }

        @media (prefers-color-scheme: dark) {
            body {
                background-color: #f3f4f6;
            }

            .email-wrapper {
                background-color: #ffffff;
            }

            h1, h2, h3 {
                color: #111827;
            }

            p, .feature-list li {
                color: #374151;
            }

            .email-footer {
                background: #2a3441;
                border-top-color: #4a5568;
            }

            .quote {
                background: #f9fafb;
            }

            .info-box {
                background: #eff6ff;
            }

            .warning-box {
                background: #fffbeb;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="email-wrapper">

        <!-- Header -->
        <div class="email-header">
            <div class="logo">
                {{ config('app.name') }}
            </div>
        </div>

        <!-- Main Content -->
        <div class="email-content">
            {{ $slot }}

            @if(isset($buttonText) && isset($buttonUrl))
                <div style="text-align: center;">
                    <a href="{{ $buttonUrl }}" class="button">{{ $buttonText }}</a>
                </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="email-footer">
            <div class="footer-text">
                &copy; {{ date('Y') }} {{ config('app.name') }}. Все права защищены.
            </div>

            @if($subcopy ?? false)
                <div class="footer-text" style="margin-top: 12px;">
                    {{ $subcopy }}
                </div>
            @endif

            <div class="footer-links">
                <a href="{{ config('app.url') }}">Веб-сайт</a>
                <a href="#">Настройки</a>
                <a href="#">Помощь</a>
            </div>
        </div>

    </div>
</div>
</body>
</html>
