{!! __('Your email address has been changed') !!}

{!! __('The email address associated with your :app account has been successfully changed.', ['app' => config('app.name')]) !!}

{!! __('New email') !!}: {!! $newEmail !!}
{!! __('Changed at') !!}: {!! $changedAt !!}

{!! __('If you made this change, no further action is required.') !!}

{!! __("Didn't make this change?") !!}
{!! __("If you didn't request this change, please contact our support team immediately to secure your account.") !!}

{!! __('Contact support') !!}: {!! $supportUrl !!}

@include('mail.partials.footer-text')
