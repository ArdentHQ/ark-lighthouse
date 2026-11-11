{!! $release->type->label() !!}: {!! $release->version !!} - {!! $release->title !!}

{!! $release->type->description() !!}

@foreach ($details as $detail)
{!! $detail['label'] !!}: {!! $detail['value'] !!}
@endforeach
@if ($delegates->isNotEmpty())

{!! __('Your :delegates', ['delegates' => $delegateTermPlural]) !!}:
@foreach ($delegates as $delegate)
- {!! $delegate->displayName() !!} ({!! $delegate->has_confirmed ? __('Confirmed') : __('Not confirmed') !!})
@endforeach
@endif

{!! __('Review update') !!}: {!! $reviewUrl !!}
{!! __('View full release notes') !!}: {!! $release->github_url !!}

--
{!! __('You\'re receiving this because you manage a claimed :delegate in :app.', ['delegate' => $delegateTermSingular, 'app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('settings.edit') !!}
