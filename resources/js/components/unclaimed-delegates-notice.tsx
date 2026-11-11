import { router, usePage } from '@inertiajs/react';
import { Fragment } from 'react';
import DismissIcon from '@/../images/icons/dismiss.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { destroy } from '@/routes/unclaimed-delegates-notice';

/**
 * Banner telling the user that delegates they claimed resigned and were
 * removed from their account, shown until it is dismissed.
 */
export function UnclaimedDelegatesNotice() {
    const terms = useNetworkTerms();
    const { unclaimedDelegates } = usePage().props;

    if (unclaimedDelegates.length === 0) {
        return null;
    }

    const isPlural = unclaimedDelegates.length > 1;

    const handleDismiss = () => {
        router.visit(destroy(), { preserveScroll: true });
    };

    return (
        <div
            role="status"
            className="flex items-start justify-between gap-2 bg-yellow-100 px-6 py-1.5 text-sm leading-5 font-medium text-yellow-900"
        >
            <p className="mt-0.5 flex items-start gap-2">
                <StatusWarningIcon
                    aria-hidden="true"
                    className="mt-0.5 size-4 shrink-0"
                />
                <span>
                    You resigned your {isPlural ? terms.plural : terms.singular}{' '}
                    {unclaimedDelegates.map((name, index) => (
                        <Fragment key={name}>
                            {index > 0 &&
                                (index === unclaimedDelegates.length - 1
                                    ? ' and '
                                    : ', ')}
                            <span className="font-semibold">{name}</span>
                        </Fragment>
                    ))}{' '}
                    and therefore {isPlural ? 'they were' : 'it was'} unclaimed
                    from your account
                </span>
            </p>
            <button
                type="button"
                onClick={handleDismiss}
                aria-label="Dismiss"
                className="flex shrink-0 cursor-pointer rounded p-1 outline-none transition-default hover:bg-yellow-200 focus-visible:ring-3 focus-visible:ring-yellow-900/50"
            >
                <DismissIcon aria-hidden="true" className="size-4" />
            </button>
        </div>
    );
}
