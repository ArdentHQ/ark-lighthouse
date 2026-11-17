@extends('mail.layout')

@section('title', $title)

@section('button-url', $actionUrl)

@section('content')
    <x-mail.hero :src="$hero" />
    <tr>
        <td class="intro-section">
            <p class="title title-flush">{{ $title }}</p>
            @foreach ($paragraphs as $paragraph)
                <p @class(['description', 'description-spaced' => ! $loop->first])>{{ $paragraph }}</p>
            @endforeach
            <x-mail.button :href="$actionUrl">{{ $actionLabel }}</x-mail.button>
            <p class="button-note">{{ $note }}</p>
        </td>
    </tr>
@endsection

@section('footer')
    <p>{{ __('© :year :app. This is an automated message.', ['year' => now()->year, 'app' => config('app.name')]) }}</p>
@endsection
