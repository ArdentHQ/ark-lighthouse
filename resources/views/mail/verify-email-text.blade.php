{!! __('Verify your email address') !!}

{!! __('Confirm your email address to finish setting up your :app account.', ['app' => config('app.name')]) !!}

{!! __('Verify email address') !!}: {!! $url !!}

{!! __('This link expires in :hours hours. If you didn\'t create an account, you can safely ignore this email.', ['hours' => $expiresInHours]) !!}

@include('mail.partials.footer-text')
