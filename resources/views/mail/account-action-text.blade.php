{!! $title !!}

@foreach ($paragraphs as $paragraph)
{!! strip_tags((string) $paragraph) !!}

@endforeach
{!! $actionLabel !!}: {!! $actionUrl !!}

{!! $note !!}

{!! __('© :year :app. This is an automated message.', ['year' => now()->year, 'app' => config('app.name')]) !!}
