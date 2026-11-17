@extends('mail.layout')

@section('title', $release->version.' - '.$release->title)

@section('button-url', $reviewUrl)

@section('content')
    <tr>
        <td class="section">
            <img src="{{ asset('images/mail/release-hero.png') }}" width="552" alt="" class="hero">
        </td>
    </tr>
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
                                    <span class="status status-success">{{ __('Confirmed') }}</span>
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
@endsection
