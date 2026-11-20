<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title>@yield('title')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <style>
        :root { color-scheme: light only; }

        @media only screen and (max-width: 599px) {
            body { padding: 0 !important; }
            .card { border-left: 0 !important; border-right: 0 !important; border-radius: 0 !important; }
            .footer { border-radius: 0 !important; }
            .header { padding: 12px 24px !important; }
            .app-name { font-size: 16px !important; line-height: 24px !important; font-weight: 600 !important; }
            .app-name-suffix { font-weight: 500 !important; }
            .delegates-label { margin-left: 16px !important; }
            .section, .intro-section { padding: 16px 24px !important; }
            .version { display: none !important; }
            .title { font-size: 14px !important; line-height: 20px !important; }
            .mobile-only { display: table !important; }
            tr.mobile-only { display: table-row !important; }
        }
    </style>
</head>
<body>
<div class="preheader">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="card">
                <tr>
                    <td class="header">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="logo-cell">
                                    <img src="{{ asset('images/mail/logo.png') }}" width="32" height="32" alt="{{ config('app.name') }}" class="logo">
                                </td>
                                <td class="app-name">
                                    {{ $appNamePrefix }} <span class="app-name-suffix">{{ $appNameSuffix }}</span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                @hasSection('illustration')
                <tr>
                    <td style="padding: 0; line-height: 0; font-size: 0;">
                        @yield('illustration')
                    </td>
                </tr>
                @endif
                @yield('content')
                <tr>
                    <td class="fallback-section section-divided">
                        <p class="fallback">
                            {{ __('Button not working? Paste this link into your browser:') }}<br>
                            <span class="fallback-url">@yield('button-url')</span>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="footer">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="footer-text">
                                    {{ __('© :year :app. This is an automated message.', ['year' => date('Y'), 'app' => config('app.name')]) }}
                                </td>
                                @hasSection('footer-preferences')
                                <td align="right" class="footer-link">
                                    <a href="{{ route('settings.edit') }}" target="_blank">{{ __('Manage notification preferences') }}</a>
                                </td>
                                @endif
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
