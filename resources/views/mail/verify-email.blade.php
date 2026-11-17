@extends('mail.layout')

@section('title', __('Verify your email address'))

@section('button-url', $url)

@section('illustration')
<img src="{{ asset('images/mail/verify-email.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ __('Verify your email address') }}</p>
            <p class="description">{{ __('Confirm your email address to finish setting up your :app account.', ['app' => config('app.name')]) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $url }}" target="_blank" class="button">{{ __('Verify email address') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __('This link expires in :hours hours. If you didn\'t create an account, you can safely ignore this email.', ['hours' => $expiresInHours]) }}</p>
        </td>
    </tr>
@endsection
