@extends('mail.layout')

@section('title', __('Upcoming milestone reminder'))

@section('button-url', $reviewUrl)

@section('footer-preferences', 'enabled')

@section('illustration')
<img src="{{ asset('images/mail/milestone-reminder.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ __('Upcoming milestone reminder') }}</p>
            <p class="description">{{ __('A network milestone is expected to activate in approximately :hours hours. The :delegates below haven\'t been marked as updated to Core :version yet.', ['hours' => $hoursUntilActivation, 'delegates' => $delegateTermPlural, 'version' => $version]) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Core version') }}</td>
                                <td align="right" class="list-value">{{ $version }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Activation height') }}</td>
                                <td align="right" class="list-value">{{ number_format($activationHeight) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="list-cell">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Estimated activation') }}</td>
                                <td align="right" class="list-value">{{ $estimatedActivation }}</td>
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
                @foreach ($delegates as $delegate)
                    <tr>
                        <td @class(['list-cell', 'delegate-name', 'list-cell-divided' => ! $loop->last])>{{ $delegate->displayName() }}</td>
                        <td align="right" @class(['list-cell', 'list-cell-divided' => ! $loop->last])>
                            <span class="status">{{ __('Not marked as updated') }}</span>
                        </td>
                    </tr>
                @endforeach
            </table>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $reviewUrl }}" target="_blank" class="button">{{ __('Review validators') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __("If you've already upgraded, mark your :delegates as updated in :app.", ['delegates' => $delegateTermPlural, 'app' => config('app.name')]) }}</p>
        </td>
    </tr>
@endsection
