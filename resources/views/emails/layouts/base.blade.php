<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', config('app.name'))</title>
    <style>
        /* === RESET === */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Trebuchet MS', 'Gill Sans', 'Gill Sans MT', Calibri, 'Segoe UI', Arial, sans-serif;
            background-color: #F3F3F3;
            color: #333333;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* === WRAPPER === */
        .email-wrapper {
            width: 100%;
            background-color: #F3F3F3;
            padding: 32px 16px;
        }

        /* === CONTAINER === */
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 16px;
            border: 1px solid #EDEDED;
            overflow: hidden;
        }

        /* === ACCENT BAR === */
        .email-accent-bar {
            height: 4px;
            background-color: #CF0025;
        }

        /* === HEADER === */
        .email-header {
            padding: 28px 40px 24px;
            text-align: center;
            border-bottom: 1px solid #EDEDED;
        }

        .email-brand {
            font-family: 'Trebuchet MS', 'Gill Sans', 'Gill Sans MT', Calibri, Arial, sans-serif;
            font-size: 22px;
            font-weight: bold;
            color: #CF0025;
            text-decoration: none;
            letter-spacing: -0.44px;
            display: block;
        }

        .email-header-title {
            font-size: 15px;
            color: #737373;
            margin-top: 6px;
            font-weight: normal;
            letter-spacing: -0.3px;
        }

        /* === CONTENT === */
        .email-content {
            padding: 32px 40px;
            font-size: 14px;
            color: #333333;
            line-height: 1.65;
        }

        .email-content p {
            margin: 0 0 14px;
            color: #333333;
        }

        .email-content p:last-child { margin-bottom: 0; }

        .email-content strong { color: #222222; }

        .email-content h3 {
            font-size: 15px;
            color: #222222;
            font-weight: bold;
            margin-bottom: 12px;
            letter-spacing: -0.3px;
        }

        /* === INFO BLOCK (credentials) === */
        .credentials {
            background-color: #F3F3F3;
            border-radius: 16px;
            padding: 0 20px;
            margin: 20px 0;
        }

        .credentials-row {
            padding: 14px 0;
            border-bottom: 1px solid #EDEDED;
            overflow: hidden;
        }

        .credentials-row:last-child { border-bottom: none; }

        .credentials-label {
            float: left;
            color: #737373;
            font-size: 13px;
        }

        .credentials-value {
            float: right;
            color: #222222;
            font-size: 13px;
            font-weight: 600;
            text-align: right;
        }

        /* === BUTTON === */
        .button-container {
            text-align: center;
            margin: 28px 0;
        }

        .button {
            display: inline-block;
            background-color: #CF0025;
            color: #ffffff !important;
            text-decoration: none;
            padding: 16px 40px;
            border-radius: 16px;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
            font-family: 'Trebuchet MS', 'Gill Sans', 'Gill Sans MT', Calibri, Arial, sans-serif;
            letter-spacing: -0.28px;
        }

        /* === NOTIFICATION BOXES === */
        .info-box {
            background-color: #F3F3F3;
            border-left: 3px solid #FDAFC0;
            border-radius: 0 16px 16px 0;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 13px;
            color: #737373;
            line-height: 1.55;
        }

        .success-box {
            background-color: #F3FBF4;
            border-left: 3px solid #4caf50;
            border-radius: 0 16px 16px 0;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 13px;
            color: #2e7d32;
            line-height: 1.55;
        }

        .warning {
            background-color: #FFF8F0;
            border-left: 3px solid #FF9800;
            border-radius: 0 16px 16px 0;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 13px;
            color: #737373;
            line-height: 1.55;
        }

        .error-box {
            background-color: #FFF0F2;
            border-left: 3px solid #CF0025;
            border-radius: 0 16px 16px 0;
            padding: 16px 20px;
            margin: 20px 0;
            font-size: 13px;
            color: #CF0025;
            line-height: 1.55;
        }

        /* === TABLE === */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 13px;
        }

        table th {
            background-color: #F3F3F3;
            color: #737373;
            font-weight: 600;
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #EDEDED;
        }

        table td {
            padding: 13px 16px;
            color: #333333;
            border-bottom: 1px solid #EDEDED;
        }

        table tr:last-child td { border-bottom: none; }

        /* === FOOTER === */
        .email-footer {
            background-color: #222222;
            border-radius: 0 0 16px 16px;
            padding: 28px 40px;
            text-align: center;
        }

        .email-footer-brand {
            font-family: 'Trebuchet MS', 'Gill Sans', 'Gill Sans MT', Calibri, Arial, sans-serif;
            font-size: 16px;
            color: #ffffff;
            font-weight: bold;
            margin-bottom: 10px;
            letter-spacing: -0.32px;
        }

        .email-footer-text {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.55);
            line-height: 1.6;
            margin: 3px 0;
        }

        .email-footer-link {
            color: #FDAFC0;
            text-decoration: none;
        }

        /* === DIVIDER === */
        .email-divider {
            height: 1px;
            background-color: #EDEDED;
            margin: 24px 0;
        }

        /* === RESPONSIVE === */
        @media (max-width: 620px) {
            .email-wrapper { padding: 12px 8px; }
            .email-header, .email-content { padding-left: 20px; padding-right: 20px; }
            .email-footer { padding: 24px 20px; }
        }
    </style>
</head>
<body>
<div class="email-wrapper">
    <div class="container">

        <div class="email-accent-bar"></div>

        <div class="email-header">
            <span class="email-brand">{{ config('app.name') }}</span>
            <div class="email-header-title">@yield('header', config('app.name'))</div>
        </div>

        <div class="email-content">
            @yield('content')
        </div>

        <div class="email-footer">
            <div class="email-footer-brand">{{ config('app.name') }}</div>
            <p class="email-footer-text">Это письмо отправлено автоматически — пожалуйста, не отвечайте на него.</p>
            <p class="email-footer-text">© {{ date('Y') }} {{ config('app.name') }}. Все права защищены.</p>
            <p class="email-footer-text"><a href="{{ config('app.url') }}" class="email-footer-link">{{ config('app.url') }}</a></p>
        </div>

    </div>
</div>
</body>
</html>

