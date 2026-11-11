{!! __('Active set') !!}: {!! $title !!}

{!! __('Only :delegates in the active set forge blocks.', ['delegates' => $delegateTermPlural]) !!}

{!! __('Round') !!}: {!! $formattedRound !!}

{!! __('Your :delegates', ['delegates' => $delegateTermPlural]) !!}:
@foreach ($changes as $change)
- {!! $change['username'] !!} ({!! $change['hasJoined'] ? __('Joined') : __('Left') !!})
@endforeach

{!! __('View dashboard') !!}: {!! $dashboardUrl !!}

@include('mail.partials.footer-text')
