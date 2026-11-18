@extends('mail.layout')

@section('title', $title)

@section('button-url', $delegateUrl)

@section('footer-preferences', 'enabled')

@section('illustration')
<img src="{{ asset($hasJoined ? 'images/mail/forging-entered.png' : 'images/mail/forging-left.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ $title }}</p>
            <p class="description">
                @if ($hasJoined)
                    {{ __('Your :delegate :username has entered the active forging set and is now eligible to forge blocks.', ['delegate' => $delegateTermSingular, 'username' => '<strong>'.$username.'</strong>']) }}
                @else
                    {{ __('Your :delegate :username has dropped out of the active forging set and is not currently eligible to forge blocks.', ['delegate' => $delegateTermSingular, 'username' => '<strong>'.$username.'</strong>']) }}
                @endif
            </p>
        </td>
    </tr>
    <tr>
        <td class="section section-divided">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Validator') }}</td>
                                <td align="right" class="list-value">{{ $username }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Current rank') }}</td>
                                <td align="right" class="list-value">#{{ number_format($rank) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="list-cell">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Status') }}</td>
                                <td align="right">
                                    @if ($hasJoined)
                                        <span @class(['status', 'status-active'])>&#9679; {{ __('Active') }}</span>
                                    @else
                                        <span @class(['status', 'status-standby'])>&#9679; {{ __('Standby') }}</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $delegateUrl }}" target="_blank" class="button">{{ __('View validator') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __("You're receiving this because forging position alerts are turned on.") }}</p>
        </td>
    </tr>
@endsection
