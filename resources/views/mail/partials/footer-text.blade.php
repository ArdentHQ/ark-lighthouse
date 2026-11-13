--
{!! __('You\'re receiving this because you manage a claimed :delegate in :app.', ['delegate' => $delegateTermSingular, 'app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('settings.edit') !!}
