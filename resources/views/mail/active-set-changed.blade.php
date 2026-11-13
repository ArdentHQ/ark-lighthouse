@extends('mail.layout')

@section('title', $title)

@section('button-url', $dashboardUrl)

@section('content')
    <tr>
        <td class="intro-section">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td @class(['badge-icon', 'badge-icon-warning' => $hasLeft, 'badge-icon-info' => ! $hasLeft])>
                        <img src="{{ asset($hasLeft ? 'images/mail/user-logout.png' : 'images/mail/user-login.png') }}" width="12" height="12" alt="">
                    </td>
                    <td @class(['badge-label', 'badge-label-warning' => $hasLeft, 'badge-label-info' => ! $hasLeft])>{{ __('Active set') }}</td>
                </tr>
            </table>
            <p class="title">{{ $title }}</p>
            <p class="description">{{ __('Only :delegates in the active set forge blocks.', ['delegates' => $delegateTermPlural]) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
                <tr>
                    <td class="list-cell">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Round') }}</td>
                                <td align="right" class="list-value">{{ $formattedRound }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td class="section section-divided">
            <p class="delegates-label">{{ __('Your :delegates', ['delegates' => $delegateTermPlural]) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list">
                @foreach ($changes as $change)
                    <tr>
                        <td @class(['list-cell', 'delegate-name', 'list-cell-divided' => ! $loop->last])>{{ $change['username'] }}</td>
                        <td align="right" @class(['list-cell', 'list-cell-divided' => ! $loop->last])>
                            @if ($change['hasJoined'])
                                <span class="status status-success">{{ __('Joined') }}</span>
                            @else
                                <span class="status">{{ __('Left') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $dashboardUrl }}" target="_blank" class="button">{{ __('View dashboard') }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
@endsection
