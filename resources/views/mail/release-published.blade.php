<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title>{{ $release->version }} - {{ $release->title }}</title>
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
            .section, .release-section { padding: 16px 24px !important; }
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
                <tr>
                    <td class="section">
                        <img src="{{ asset('images/mail/release-hero.png') }}" width="552" alt="" class="hero">
                    </td>
                </tr>
                <tr>
                    <td class="release-section">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td @class(['badge-icon', 'badge-icon-warning' => $isNetworkUpgrade, 'badge-icon-info' => ! $isNetworkUpgrade])>
                                    <img src="{{ asset($isNetworkUpgrade ? 'images/mail/alert.png' : 'images/mail/wrench.png') }}" width="12" height="12" alt="">
                                </td>
                                <td @class(['badge-label', 'badge-label-warning' => $isNetworkUpgrade, 'badge-label-info' => ! $isNetworkUpgrade])>{{ $release->type->label() }}</td>
                            </tr>
                        </table>
                        <p class="title">
                            <span class="version">{{ $release->version }}<span class="title-divider">|</span></span>{{ $release->title }}
                        </p>
                        <p class="description">{{ $release->type->description() }}</p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" @class(['list', 'details', 'mobile-only' => $activation === null])>
                            @foreach ($details as $detail)
                                <tr @class(['mobile-only' => $detail['isMobileOnly']])>
                                    <td @class(['list-cell', 'list-cell-divided' => ! $loop->last])>
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td class="list-label">{{ $detail['label'] }}</td>
                                                <td align="right" class="list-value">{{ $detail['value'] }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="section section-divided">
                        @if ($delegates->isNotEmpty())
                            <p class="delegates-label">{{ __('Your :delegates', ['delegates' => $delegateTermPlural]) }}</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list">
                                @foreach ($delegates as $delegate)
                                    <tr>
                                        <td @class(['list-cell', 'delegate-name', 'list-cell-divided' => ! $loop->last])>{{ $delegate->displayName() }}</td>
                                        <td align="right" @class(['list-cell', 'list-cell-divided' => ! $loop->last])>
                                            @if ($delegate->has_confirmed)
                                                <span class="status status-confirmed">{{ __('Confirmed') }}</span>
                                            @else
                                                <span class="status">{{ __('Not confirmed') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                            <tr>
                                <td align="center" class="button-cell">
                                    <a href="{{ $reviewUrl }}" target="_blank" class="button">{{ __('Review update') }}</a>
                                </td>
                            </tr>
                        </table>
                        <p class="secondary-link">
                            <a href="{{ $release->github_url }}" target="_blank">{{ __('View full release notes') }}&nbsp;<img src="{{ asset('images/mail/external-link.png') }}" width="12" height="12" alt=""></a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="fallback-section section-divided">
                        <p class="fallback">
                            {{ __('Button not working? Paste this link into your browser:') }}<br>
                            <span class="fallback-url">{{ $reviewUrl }}</span>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="footer">
                        <p>
                            {{ __('You\'re receiving this because you manage a claimed :delegate in :app.', ['delegate' => $delegateTermSingular, 'app' => config('app.name')]) }}<br>
                            <a href="{{ route('settings.edit') }}" target="_blank">{{ __('Manage notification preferences') }}</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
