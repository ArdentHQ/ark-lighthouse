@if ($hasJoined)
{!! __(':username entered the active set', ['username' => $username]) !!}

{!! __('Your :delegate :username has entered the active forging set and is now eligible to forge blocks.', ['delegate' => $delegateTermSingular, 'username' => $username]) !!}
@else
{!! __(':username left the active set', ['username' => $username]) !!}

{!! __('Your :delegate :username has dropped out of the active forging set and is not currently eligible to forge blocks.', ['delegate' => $delegateTermSingular, 'username' => $username]) !!}
@endif

{!! __('Validator') !!}: {!! $username !!}
{!! __('Current rank') !!}: #{!! number_format($rank) !!}
{!! __('Status') !!}: {!! $hasJoined ? __('Active') : __('Standby') !!}

{!! __('View validator') !!}: {!! $delegateUrl !!}

--
{!! __('© :year :app. This is an automated message.', ['year' => date('Y'), 'app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('settings.edit') !!}
