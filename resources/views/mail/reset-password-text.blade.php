{!! __('Reset your password') !!}

{!! __('We received a request to reset the password for your :app account. Click the button below to create a new password.', ['app' => config('app.name')]) !!}

{!! __('Reset password') !!}: {!! $url !!}

{!! __('This link expires in :minutes minutes. If you didn\'t request a password reset, you can safely ignore this email. Your password will remain unchanged.', ['minutes' => $expiresInMinutes]) !!}

@include('mail.partials.footer-text')
