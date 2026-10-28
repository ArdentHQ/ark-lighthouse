@php
    $isNetworkUpgrade = $release->type === \App\Enums\ReleaseType::NetworkUpgrade;
    $font = "font-family: Inter, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;";
    [$appNamePrefix, $appNameSuffix] = array_pad(explode(' ', config()->string('app.name'), 2), 2, '');
    $details = [
        ['label' => __('Core version'), 'value' => $release->version, 'isMobileOnly' => true],
        ...($activation === null ? [] : [
            ['label' => __('Activates'), 'value' => __('est. :date UTC', ['date' => $activation->activatesAt->utc()->format('j M, H:i')]), 'isMobileOnly' => false],
            ['label' => __('Activation height'), 'value' => number_format($activation->height), 'isMobileOnly' => false],
        ]),
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $release->version }} - {{ $release->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <style>
        .mobile-only { display: none; }

        @media only screen and (max-width: 599px) {
            .email-body { padding: 0 !important; }
            .email-card { border-left: 0 !important; border-right: 0 !important; border-radius: 0 !important; }
            .email-footer { border-radius: 0 !important; }
            .email-header { padding: 12px 24px !important; }
            .email-app-name { font-size: 16px !important; line-height: 24px !important; font-weight: 600 !important; }
            .email-app-name-suffix { font-weight: 500 !important; }
            .email-delegates-label { margin-left: 16px !important; }
            .email-section { padding: 16px 24px !important; }
            .email-version { display: none !important; }
            .email-title { font-size: 14px !important; line-height: 20px !important; }
            .mobile-only { display: table !important; }
            tr.mobile-only { display: table-row !important; }
        }
    </style>
</head>
<body class="email-body" style="margin: 0; padding: 24px 16px; background-color: #f7fafb; {{ $font }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="email-card" style="width: 100%; max-width: 600px; border: 1px solid #dbdee5; border-radius: 12px; border-collapse: separate; background-color: #ffffff;">
                <tr>
                    <td class="email-header" style="padding: 20px 24px; border-bottom: 1px solid #dbdee5;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td style="padding-right: 12px;">
                                    <img src="{{ asset('images/mail/logo.png') }}" width="32" height="32" alt="" style="display: block;">
                                </td>
                                <td class="email-app-name" style="{{ $font }} font-size: 18px; line-height: 30px; font-weight: 700; color: #212225;">
                                    {{ $appNamePrefix }} <span class="email-app-name-suffix">{{ $appNameSuffix }}</span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="email-section" style="padding: 12px 24px;">
                        <img src="{{ asset('images/mail/release-hero.png') }}" width="552" alt="" style="display: block; width: 100%; max-width: 552px; height: auto;">
                    </td>
                </tr>
                <tr>
                    <td class="email-section" style="padding: 24px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                @if ($isNetworkUpgrade)
                                    <td style="padding: 5px; background-color: #ffe6b8; border: 1px solid #ffd486; border-radius: 4px 0 0 4px;">
                                        <img src="{{ asset('images/mail/alert.png') }}" width="12" height="12" alt="" style="display: block;">
                                    </td>
                                    <td style="{{ $font }} padding: 3px 9px; background-color: #fcfdfd; border: 1px solid #ffd486; border-left: 0; border-radius: 0 4px 4px 0; font-size: 12px; line-height: 16px; font-weight: 600; color: #ec5c08;">
                                        {{ __('Network upgrade') }}
                                    </td>
                                @else
                                    <td style="{{ $font }} padding: 3px 9px; background-color: #fcfdfd; border: 1px solid #dbdee5; border-radius: 4px; font-size: 12px; line-height: 16px; font-weight: 600; color: #637282;">
                                        {{ __('Regular release') }}
                                    </td>
                                @endif
                            </tr>
                        </table>
                        <p class="email-title" style="{{ $font }} margin: 8px 0 2px; font-size: 20px; line-height: 32px; font-weight: 600; color: #212225;">
                            <span class="email-version">{{ $release->version }}<span style="padding: 0 12px; color: #dbdee5;">|</span></span>{{ $release->title }}
                        </p>
                        <p style="{{ $font }} margin: 0; font-size: 14px; line-height: 20px; color: #637282;">
                            @if ($isNetworkUpgrade)
                                {{ __('This release changes protocol rules. Upgrade your nodes before activation to remain compatible with the network.') }}
                            @else
                                {{ __('This release has no protocol activation requirement. Upgrade your nodes when convenient.') }}
                            @endif
                        </p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="{{ $activation === null ? 'mobile-only' : '' }}" style="margin-top: 16px; border: 1px solid #dbdee5; border-radius: 8px; border-collapse: separate;">
                            @foreach ($details as $detail)
                                <tr @class(['mobile-only' => $detail['isMobileOnly']])>
                                    <td style="padding: 8px 12px; {{ $loop->last ? '' : 'border-bottom: 1px solid #dbdee5;' }}">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="{{ $font }} white-space: nowrap; font-size: 14px; line-height: 20px; color: #637282;">{{ $detail['label'] }}</td>
                                                <td align="right" style="{{ $font }} padding-left: 8px; white-space: nowrap; font-size: 14px; line-height: 20px; font-weight: 600; color: #212225;">{{ $detail['value'] }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="email-section" style="padding: 12px 24px; border-top: 1px solid #dbdee5;">
                        @if ($delegates->isNotEmpty())
                            <p class="email-delegates-label" style="{{ $font }} margin: 0 0 6px 12px; font-size: 14px; line-height: 20px; font-weight: 500; color: #637282;">{{ __('Your delegates') }}</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 1px solid #dbdee5; border-radius: 8px; border-collapse: separate;">
                                @foreach ($delegates as $delegate)
                                    <tr>
                                        <td style="{{ $font }} padding: 8px 12px; {{ $loop->last ? '' : 'border-bottom: 1px solid #dbdee5;' }} font-size: 14px; line-height: 20px; font-weight: 600; color: #212225;">
                                            {{ $delegate->username }}
                                        </td>
                                        <td align="right" style="padding: 8px 12px; {{ $loop->last ? '' : 'border-bottom: 1px solid #dbdee5;' }}">
                                            <span style="{{ $font }} display: inline-block; padding: 1px 8px; background-color: #ffffff; border: 1px solid #ffd486; border-radius: 4px; font-size: 12px; line-height: 16px; font-weight: 600; color: #ec5c08;">{{ __('Not confirmed') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 16px;">
                            <tr>
                                <td align="center" style="border-radius: 4px; background-color: #007dff;">
                                    <a href="{{ $reviewUrl }}" style="{{ $font }} display: block; padding: 8px 12px; font-size: 14px; line-height: 20px; font-weight: 600; color: #ffffff; text-decoration: none;">{{ __('Review update') }}</a>
                                </td>
                            </tr>
                        </table>
                        <p style="{{ $font }} margin: 12px 0 0; text-align: center; font-size: 14px; line-height: 20px; font-weight: 600;">
                            <a href="{{ $release->github_url }}" style="color: #007dff; text-decoration: none;">{{ __('View full release notes') }}&nbsp;<img src="{{ asset('images/mail/external-link.png') }}" width="12" height="12" alt="" style="vertical-align: -1px;"></a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 12px 24px 24px; border-top: 1px solid #dbdee5;">
                        <p style="{{ $font }} margin: 0; padding: 12px 16px; background-color: #eef3f5; border-radius: 8px; font-size: 14px; line-height: 20px; color: #637282;">
                            {{ __('Button not working? Paste this link into your browser:') }}<br>
                            <span style="font-weight: 500; color: #212225; word-break: break-all;">{{ $reviewUrl }}</span>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="email-footer" style="padding: 12px 24px; background-color: #dbdee5; border-radius: 0 0 12px 12px;">
                        <p style="{{ $font }} margin: 0; font-size: 12px; line-height: 16px; font-weight: 500; color: #637282;">
                            {{ __('You\'re receiving this because you manage a claimed delegate in :app.', ['app' => config('app.name')]) }}<br>
                            <a href="{{ route('profile.edit') }}" style="color: #007dff; text-decoration: underline;">{{ __('Manage notification preferences') }}</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
