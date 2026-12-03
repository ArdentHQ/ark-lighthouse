import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/utils';

type SettingsSwitchProperties = Omit<
    ComponentPropsWithoutRef<'button'>,
    'role' | 'type' | 'children'
> & {
    isChecked: boolean;
    isLocked?: boolean;
    isDisabled?: boolean;
};

/**
 * Highlights on hover of a parent `group/preference`, so a whole row can act as its label.
 */
export function SettingsSwitch({
    isChecked,
    isLocked = false,
    isDisabled = false,
    className,
    ...props
}: SettingsSwitchProperties) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={isChecked}
            disabled={isLocked || isDisabled}
            className={cn(
                'relative inline-flex h-5 w-8.5 shrink-0 cursor-pointer rounded-full outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed',
                isLocked
                    ? 'bg-blue-200 dark:bg-dark-950 dark:inset-ring dark:inset-ring-dark-800'
                    : isChecked
                      ? 'bg-blue-600 dark:bg-dark-blue-500'
                      : 'bg-gray-300 dark:bg-dark-950 dark:inset-ring dark:inset-ring-dark-800',
                !isLocked &&
                    !isDisabled &&
                    'group-hover/preference:bg-blue-700 dark:group-hover/preference:bg-dark-blue-600 dark:group-hover/preference:inset-ring-0',
                isDisabled && 'opacity-50',
                className,
            )}
            {...props}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'absolute top-0.5 left-0.5 size-4 rounded-full transition-transform duration-200',
                    isLocked
                        ? 'bg-blue-100 dark:bg-dark-500'
                        : isChecked
                          ? 'bg-white dark:bg-dark-blue-100'
                          : 'bg-white dark:bg-dark-300',
                    !isLocked &&
                        !isDisabled &&
                        'dark:group-hover/preference:bg-dark-blue-50',
                    isChecked && 'translate-x-3.5',
                )}
            />
        </button>
    );
}
