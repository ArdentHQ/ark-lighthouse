@extends('mail.layout')

@section('title', __('Your email address has been changed'))

@section('button-url', $supportUrl)

@section('illustration')
<img src="{{ asset('images/mail/email-changed.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ __('Your email address has been changed') }}</p>
            <p class="description">{{ __('The email address associated with your :app account has been successfully changed.', ['app' => config('app.name')]) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('New email') }}</td>
                                <td align="right" class="list-value">{{ $newEmail }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="list-cell">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Changed at') }}</td>
                                <td align="right" class="list-value">{{ $changedAt }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <p class="description" style="margin-top: 16px;">{{ __('If you made this change, no further action is required.') }}</p>
        </td>
    </tr>
    <tr>
        <td class="section section-divided">
            <p class="title" style="font-size: 16px; line-height: 24px;">{{ __("Didn't make this change?") }}</p>
            <p class="description">{{ __("If you didn't request this change, please contact our support team immediately to secure your account.") }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $supportUrl }}" target="_blank" class="button">{{ __('Contact support') }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
@endsection
