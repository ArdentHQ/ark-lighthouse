import type { ComponentPropsWithoutRef } from 'react';
import { UpdateStatusBadge } from '@/components/dashboard/update-status-badge';
import { DelegateName } from '@/components/delegates/delegate-name';
import { Divider } from '@/components/divider';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import type { UpgradeDelegate } from '@/types';

export type ConfirmationMode = 'confirm' | 'remove';

type UpgradeConfirmationRowProperties = Omit<
    ComponentPropsWithoutRef<'li'>,
    'onToggle'
> & {
    delegate: UpgradeDelegate;
    mode: ConfirmationMode;
    isSelected: boolean;
    isDisabled: boolean;
    onToggle: (address: string) => void;
};

export function UpgradeConfirmationRow({
    delegate,
    mode,
    isSelected,
    isDisabled,
    onToggle,
    className,
    ...properties
}: UpgradeConfirmationRowProperties) {
    const isConfirmedAlready = mode === 'confirm' && delegate.isUpdated;

    return (
        <li
            className={cn(
                'flex items-center justify-between gap-2 rounded border border-gray-300 px-3 py-2 dark:border-dark-700',
                isSelected && 'border-blue-200 bg-gray-200 dark:bg-dark-800',
                isDisabled && 'bg-gray-100 dark:bg-dark-950',
                className,
            )}
            {...properties}
        >
            <label
                className={cn(
                    'flex items-center gap-2 text-sm leading-5',
                    isDisabled ? 'cursor-not-allowed' : 'cursor-pointer',
                )}
            >
                <Checkbox
                    checked={isSelected || isConfirmedAlready}
                    disabled={isDisabled}
                    onCheckedChange={() => onToggle(delegate.address)}
                    className={cn(
                        'border-2 border-gray-300 dark:border-dark-700 dark:bg-dark-900 dark:data-[state=checked]:border-dark-blue-500 dark:data-[state=checked]:bg-dark-blue-500',
                        isConfirmedAlready &&
                            'disabled:opacity-100 data-[state=checked]:border-gray-300 data-[state=checked]:bg-gray-200 data-[state=checked]:text-gray-500 dark:data-[state=checked]:border-dark-700 dark:data-[state=checked]:bg-dark-800 dark:data-[state=checked]:text-dark-500',
                    )}
                />
                <span
                    className={cn(
                        'font-semibold',
                        isSelected && 'text-blue-600 dark:text-dark-blue-400',
                        isDisabled && 'text-gray-500 dark:text-dark-500',
                        !isSelected &&
                            !isDisabled &&
                            'text-gray-900 dark:text-dark-50',
                    )}
                >
                    <DelegateName delegate={delegate} />
                </span>
                {delegate.rank !== null && (
                    <span className="hidden items-center gap-2 text-gray-700 sm:flex dark:text-dark-200">
                        <Divider />#{delegate.rank}
                    </span>
                )}
            </label>
            <UpdateStatusBadge isUpdated={delegate.isUpdated} />
        </li>
    );
}
