{!! __('Your email address has been changed') !!}

{!! __('The email address associated with your :app account has been successfully changed.', ['app' => config('app.name')]) !!}

@foreach ($details as $detail)
{!! $detail['label'] !!}: {!! $detail['value'] !!}
@endforeach

{!! __('If you made this change, no further action is required.') !!}

{!! __('Didn\'t make this change?') !!}
{!! __('If you didn\'t request this change, please contact our support team immediately to secure your account.') !!}

{!! __('Contact support') !!}: {!! $supportUrl !!}

{!! __('© :year :app. This is an automated message.', ['year' => now()->year, 'app' => config('app.name')]) !!}
