@if ($isNetworkUpgrade)
{!! $release->type->label() !!}: {!! $release->version !!} - {!! $release->title !!}

{!! $release->type->description() !!}

{!! __('View full release notes') !!}: {!! $release->github_url !!}
@if ($activation !== null)

{!! __('Estimated activation') !!}: {!! $estimatedActivation !!}
{!! __('Activation height') !!}: {!! number_format($activation->height) !!}
@endif
@if ($delegates->isNotEmpty())

{!! __('Your :delegates', ['delegates' => $delegateTermPlural]) !!}:
@foreach ($delegates as $delegate)
- {!! $delegate->displayName() !!} ({!! $delegate->has_confirmed ? __('Confirmed') : __('Not marked as updated') !!})
@endforeach
@endif

{!! __('Review update') !!}: {!! $reviewUrl !!}
@else
{!! $release->type->label() !!}: {!! $release->version !!} - {!! $release->title !!}

{!! __('Core :version — :title has been released. This update includes improvements, fixes, and other changes to the network software. This is a regular release. You can review the changes and upgrade at your convenience.', ['version' => $release->version, 'title' => $release->title]) !!}

{!! __('View release details') !!}: {!! $reviewUrl !!}
@endif

{!! __("If you've already upgraded, mark your :delegates as updated in :app.", ['delegates' => $delegateTermPlural, 'app' => config('app.name')]) !!}

--
{!! __('© :year :app. This is an automated message.', ['year' => date('Y'), 'app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('settings.edit') !!}
