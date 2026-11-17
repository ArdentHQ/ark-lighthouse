@extends('mail.layout')

@section('title', __('Your email address has been changed'))

@section('button-url', $supportUrl)

@section('content')
    <x-mail.hero src="images/mail/email-changed-hero.png" />
    <tr>
        <td class="intro-section">
            <p class="title title-flush">{{ __('Your email address has been changed') }}</p>
            <p class="description">{{ __('The email address associated with your :app account has been successfully changed.', ['app' => config('app.name')]) }}</p>
            <x-mail.details :rows="$details" />
            <p class="description description-spaced">{{ __('If you made this change, no further action is required.') }}</p>
        </td>
    </tr>
    <tr>
        <td class="intro-section section-divided">
            <p class="subtitle">{{ __('Didn\'t make this change?') }}</p>
            <p class="description">{{ __('If you didn\'t request this change, please contact our support team immediately to secure your account.') }}</p>
            <x-mail.button :href="$supportUrl">{{ __('Contact support') }}</x-mail.button>
        </td>
    </tr>
@endsection

@section('footer')
    @include('mail.partials.automated-footer')
@endsection
