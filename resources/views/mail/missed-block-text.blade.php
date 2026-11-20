{!! __('Your :delegate missed a block', ['delegate' => $delegateTermSingular]) !!}

{!! __('Your :delegate :username missed a scheduled block.', ['delegate' => $delegateTermSingular, 'username' => $username]) !!}

{!! __('Validator') !!}: {!! $username !!}
{!! __('Block height') !!}: {!! number_format($blockHeight) !!}
{!! __('Missed at') !!}: {!! $missedAt !!}

{!! __("Please check your :delegate's status and make sure the node is online and synchronized.", ['delegate' => $delegateTermSingular]) !!}

{!! __('Review validators') !!}: {!! $reviewUrl !!}

{!! __("You won't receive another missed-block alert for this :delegate until it successfully forges again.", ['delegate' => $delegateTermSingular]) !!}

--
{!! __('© :year :app. This is an automated message.', ['year' => date('Y'), 'app' => config('app.name')]) !!}
{!! __('Manage notification preferences') !!}: {!! route('settings.edit') !!}
