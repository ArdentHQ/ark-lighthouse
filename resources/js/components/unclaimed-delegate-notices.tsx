import { router, usePage } from '@inertiajs/react';
import RemoveIcon from '@/../images/icons/remove.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import type { UnclaimedDelegateNotice } from '@/types';
import { destroy } from '@/routes/unclaimed-delegate-notices';

type UnclaimedDelegateNoticeBannerProperties = {
    notice: UnclaimedDelegateNotice;
};

/**
 * Banners telling the user that delegates they claimed resigned and were
 * removed from their account, one per delegate until it is dismissed.
 */
export function UnclaimedDelegateNotices() {
    const { unclaimedDelegateNotices } = usePage().props;

    if (unclaimedDelegateNotices.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col">
            {unclaimedDelegateNotices.map((notice) => (
                <UnclaimedDelegateNoticeBanner
                    key={notice.id}
                    notice={notice}
                />
            ))}
        </div>
    );
}

function UnclaimedDelegateNoticeBanner({
    notice,
}: UnclaimedDelegateNoticeBannerProperties) {
    const handleDismiss = () => {
        router.visit(destroy(notice.id), { preserveScroll: true });
    };

    return (
        <div
            role="status"
            className="flex items-center justify-between gap-2 bg-yellow-100 px-6 py-1.5 text-sm leading-5 font-medium text-yellow-900"
        >
            <p className="flex items-center gap-2">
                <StatusWarningIcon
                    aria-hidden="true"
                    className="size-4 shrink-0"
                />
                <span>
                    You resigned your delegate{' '}
                    <span className="font-semibold">{notice.username}</span> and
                    therefore it was unclaimed from your account
                </span>
            </p>
            <button
                type="button"
                onClick={handleDismiss}
                aria-label="Dismiss"
                className="flex shrink-0 cursor-pointer rounded p-1 outline-none transition-default hover:bg-yellow-200 focus-visible:ring-3 focus-visible:ring-yellow-900/50"
            >
                <span className="flex size-4 items-center justify-center">
                    <RemoveIcon aria-hidden="true" className="size-3" />
                </span>
            </button>
        </div>
    );
}
