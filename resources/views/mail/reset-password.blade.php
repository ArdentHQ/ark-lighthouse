@extends('mail.layout')

@section('title', __('Reset your password'))

@section('button-url', $url)

@section('illustration')
<img src="{{ asset('images/mail/reset-password.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ __('Reset your password') }}</p>
            <p class="description">
                {{ __('We received a request to reset the password for your :app account.', ['app' => config('app.name')]) }}<br>
                {{ __('Click the button below to create a new password.') }}
            </p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $url }}" target="_blank" class="button">{{ __('Reset password') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __('This link expires in :minutes minutes. If you didn\'t request a password reset, you can safely ignore this email. Your password will remain unchanged.', ['minutes' => $expiresInMinutes]) }}</p>
        </td>
    </tr>
@endsection
