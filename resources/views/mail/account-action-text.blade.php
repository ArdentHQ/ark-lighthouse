{!! $title !!}

@foreach ($paragraphs as $paragraph)
{!! strip_tags((string) $paragraph) !!}

@endforeach
{!! $actionLabel !!}: {!! $actionUrl !!}

{!! $note !!}

@include('mail.partials.footer-text')
