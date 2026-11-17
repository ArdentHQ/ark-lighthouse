@extends('mail.layout')

@section('title', __('Confirm your new email address'))

@section('button-url', $url)

@section('illustration')
<img src="{{ asset('images/mail/confirm-email.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ __('Confirm your new email address') }}</p>
            <p class="description">
                {{ __('You requested to change the email address on your :app account to :email.', ['app' => config('app.name'), 'email' => $newEmail]) }}<br>
                {{ __('Click the button below to confirm it. Until you do, we\'ll keep using your current address.') }}
            </p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $url }}" target="_blank" class="button">{{ __('Verify email address') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __('This link expires in :hours hours. If you didn\'t request this, ignore this email and your address won\'t change. We\'d also recommend changing your password.', ['hours' => $expiresInHours]) }}</p>
        </td>
    </tr>
@endsection
