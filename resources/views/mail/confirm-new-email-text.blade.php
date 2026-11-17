{!! __('Confirm your new email address') !!}

{!! __('You requested to change the email address on your :app account to :email. Click the button below to confirm it. Until you do, we\'ll keep using your current address.', ['app' => config('app.name'), 'email' => $newEmail]) !!}

{!! __('Verify email address') !!}: {!! $url !!}

{!! __('This link expires in :hours hours. If you didn\'t request this, ignore this email and your address won\'t change. We\'d also recommend changing your password.', ['hours' => $expiresInHours]) !!}

@include('mail.partials.footer-text')
