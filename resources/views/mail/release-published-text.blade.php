{!! $release->type->label() !!}: {!! $release->version !!} - {!! $release->title !!}

{!! $release->type->description() !!}
@if ($isUpdate)

{!! __('The details of this release have changed since our last email.') !!}
@endif

@foreach ($details as $detail)
{!! $detail['label'] !!}: {!! $detail['value'] !!}
@endforeach
@if ($delegates->isNotEmpty())

{!! __('Your delegates') !!}:
@foreach ($delegates as $delegate)
- {!! $delegate->username !!} ({!! __('Not confirmed') !!})
@endforeach
@endif

{!! __('Review update') !!}: {!! $reviewUrl !!}
{!! __('View full release notes') !!}: {!! $release->github_url !!}

--
{!! __('You\'re receiving this because you manage a claimed delegate in :app.', ['app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('profile.edit') !!}
