{!! __('Upcoming milestone reminder') !!}

{!! __('A network milestone is expected to activate in approximately :hours hours. The :delegates below haven\'t been marked as updated to Core :version yet.', ['hours' => $hoursUntilActivation, 'delegates' => $delegateTermPlural, 'version' => $version]) !!}

{!! __('Core version') !!}: {!! $version !!}
{!! __('Activation height') !!}: {!! number_format($activationHeight) !!}
{!! __('Estimated activation') !!}: {!! $estimatedActivation !!}

{!! __('Your :delegates', ['delegates' => $delegateTermPlural]) !!}:
@foreach ($delegates as $delegate)
- {!! $delegate->displayName() !!}
@endforeach

{!! __('Review validators') !!}: {!! $reviewUrl !!}

{!! __("If you've already upgraded, mark your :delegates as updated in :app.", ['delegates' => $delegateTermPlural, 'app' => config('app.name')]) !!}

--
{!! __('© :year :app. This is an automated message.', ['year' => date('Y'), 'app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('settings.edit') !!}
