@extends('mail.layout')

@section('title', __('Your :delegate missed a block', ['delegate' => $delegateTermSingular]))

@section('button-url', $reviewUrl)

@section('footer-preferences', 'enabled')

@section('illustration')
<img src="{{ asset('images/mail/missed-block.png') }}" width="600" height="188" alt="" class="illustration">
@endsection

@section('content')
    <tr>
        <td class="intro-section">
            <p class="title">{{ __('Your :delegate missed a block', ['delegate' => $delegateTermSingular]) }}</p>
            <p class="description">{{ __('Your :delegate :username missed a scheduled block.', ['delegate' => $delegateTermSingular, 'username' => '<strong>'.$username.'</strong>']) }}</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="list details">
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Validator') }}</td>
                                <td align="right" class="list-value">{{ $username }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td @class(['list-cell', 'list-cell-divided'])>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Block height') }}</td>
                                <td align="right" class="list-value">{{ number_format($blockHeight) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="list-cell">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="list-label">{{ __('Missed at') }}</td>
                                <td align="right" class="list-value">{{ $missedAt }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <p class="description" style="margin-top: 16px;">{{ __("Please check your :delegate's status and make sure the node is online and synchronized.", ['delegate' => $delegateTermSingular]) }}</p>
        </td>
    </tr>
    <tr>
        <td class="section section-divided">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="button-table" style="margin-top: 0;">
                <tr>
                    <td align="center" class="button-cell">
                        <a href="{{ $reviewUrl }}" target="_blank" class="button">{{ __('Review validators') }}</a>
                    </td>
                </tr>
            </table>
            <p class="button-note">{{ __("You won't receive another missed-block alert for this :delegate until it successfully forges again.", ['delegate' => $delegateTermSingular]) }}</p>
        </td>
    </tr>
@endsection
