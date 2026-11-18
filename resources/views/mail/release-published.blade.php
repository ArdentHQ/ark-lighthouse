@extends('mail.layout')

@section('title', $release->version.' - '.$release->title)

@section('button-url', $reviewUrl)

@section('footer-preferences', 'enabled')

@section('illustration')
<img src="{{ asset($isNetworkUpgrade ? 'images/mail/release-upgrade.png' : 'images/mail/release-regular.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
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
            @if ($isNetworkUpgrade)
                <p class="description">{{ $release->type->description() }}</p>
                <p class="release-link">
                    <a href="{{ $release->github_url }}" target="_blank">{{ __('View full release notes') }}&nbsp;<img src="{{ asset('images/mail/external-link.png') }}" width="12" height="12" alt=""></a>
                </p>
                @if ($activation !== null)
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
                        <tr>
                            <td @class(['list-cell', 'list-cell-divided'])>
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td class="list-label">{{ __('Estimated activation') }}</td>
                                        <td align="right" class="list-value">{{ $estimatedActivation }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td class="list-cell">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td class="list-label">{{ __('Activation height') }}</td>
                                        <td align="right" class="list-value">{{ number_format($activation->height) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                @endif
            @else
                <p class="description">
                    {{ __('Core :version — :title has been released.', ['version' => $release->version, 'title' => $release->title]) }}<br>
                    {{ __('This update includes improvements, fixes, and other changes to the network software.') }}<br>
                    {{ __('This is a regular release. You can review the changes and upgrade at your convenience.') }}
                </p>
            @endif
        </td>
    </tr>
    @if ($isNetworkUpgrade && $delegates->isNotEmpty())
    <tr>
        <td class="section section-divided">
            <p class="delegates-label">{{ __('Your :delegates', ['delegates' => $delegateTermPlural]) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list">
                @foreach ($delegates as $delegate)
                    <tr>
                        <td @class(['list-cell', 'delegate-name', 'list-cell-divided' => ! $loop->last])>{{ $delegate->displayName() }}</td>
                        <td align="right" @class(['list-cell', 'list-cell-divided' => ! $loop->last])>
                            @if ($delegate->has_confirmed)
                                <span class="status status-success">{{ __('Confirmed') }}</span>
                            @else
                                <span class="status">{{ __('Not marked as updated') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $reviewUrl }}" target="_blank" class="button">{{ __('Review update') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __("If you've already upgraded, mark your :delegates as updated in :app.", ['delegates' => $delegateTermPlural, 'app' => config('app.name')]) }}</p>
        </td>
    </tr>
    @else
    <tr>
        <td class="section section-divided">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table" style="margin-top: 0;">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $reviewUrl }}" target="_blank" class="button">{{ __('View release details') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __("If you've already upgraded, mark your :delegates as updated in :app.", ['delegates' => $delegateTermPlural, 'app' => config('app.name')]) }}</p>
        </td>
    </tr>
    @endif
@endsection
