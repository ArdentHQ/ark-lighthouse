import { formatCountdown } from '@/hooks/use-countdown';
import { cn } from '@/lib/utils';

type ClaimExpiryBadgeProperties = {
    secondsRemaining: number;
    className?: string;
};

/**
 * Time left to sign the claim message, or an expired label once it ran out.
 */
export function ClaimExpiryBadge({
    secondsRemaining,
    className,
}: ClaimExpiryBadgeProperties) {
    if (secondsRemaining === 0) {
        return (
            <span className="rounded border border-red-400 bg-red-50 px-2 py-0.75 text-center text-xs leading-4 font-semibold text-red-400">
                Expired
            </span>
        );
    }

    return (
        <span
            className={cn(
                'flex text-center text-xs leading-4 font-semibold text-gray-700 dark:text-dark-200',
                className,
            )}
        >
            <span className="rounded-l border border-gray-300 bg-gray-200 px-2 py-0.75 dark:border-dark-700 dark:bg-dark-800">
                Expires in
            </span>
            <span
                suppressHydrationWarning
                className="rounded-r border-y border-r border-gray-300 bg-gray-50 px-2 py-0.75 tabular-nums dark:border-dark-700 dark:bg-dark-900"
            >
                {formatCountdown(secondsRemaining)}
            </span>
        </span>
    );
}
