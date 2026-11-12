import DoubleCheckIcon from '@/../images/icons/double-check.svg?react';

type DelegateClaimBadgeProperties = {
    isClaimed: boolean;
};

export function DelegateClaimBadge({
    isClaimed,
}: DelegateClaimBadgeProperties) {
    if (!isClaimed) {
        return (
            <span className="inline-flex rounded border border-gray-300 bg-gray-50 px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-gray-500 dark:border-dark-700 dark:bg-transparent dark:text-dark-500">
                Not Claimed
            </span>
        );
    }

    return (
        <span className="inline-flex items-stretch">
            <span className="flex items-center rounded-l border border-green-200 bg-green-100 p-1 text-green-700 dark:border-green-500 dark:bg-green-900 dark:text-green-500">
                <DoubleCheckIcon aria-hidden="true" />
            </span>
            <span className="rounded-r border-y border-r border-green-200 bg-gray-50 px-2.25 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-green-700 dark:border-green-500 dark:bg-transparent dark:text-green-500">
                Claimed
            </span>
        </span>
    );
}
