import type { ComponentType, ReactNode, SVGProps } from 'react';

import { SettingsSwitch } from '@/components/settings/settings-switch';
import { cn } from '@/lib/utils';

type NotificationPreferenceRowProperties = {
    id: string;
    title: string;
    description: string;
    icon?: ComponentType<SVGProps<SVGSVGElement>>;
    isEnabled: boolean;
    isLocked?: boolean;
    isDisabled?: boolean;
    /** Shows a "Coming soon" tag in place of the switch. */
    isComingSoon?: boolean;
    onToggle?: () => void;
    /** Extra settings shown under the row, e.g. a webhook URL field. */
    children?: ReactNode;
};

/**
 * A switch row meant to be stacked in a list: rows share their borders, and
 * enabled rows sit on top so their highlighted border shows in full.
 */
export function NotificationPreferenceRow({
    id,
    title,
    description,
    icon: Icon,
    isEnabled,
    isLocked = false,
    isDisabled = false,
    isComingSoon = false,
    onToggle,
    children,
}: NotificationPreferenceRowProperties) {
    const isMuted = isComingSoon || isDisabled;
    const isActive = isEnabled && !isMuted;

    return (
        <div
            className={cn(
                'flex flex-col gap-2 border px-4 py-3 transition-default not-first:-mt-px first:rounded-t-xl first:pt-4 last:rounded-b-xl last:pb-4',
                isActive &&
                    'relative border-blue-200 bg-gray-100 dark:border-dark-700 dark:bg-dark-950',
                isMuted &&
                    'border-gray-300 bg-gray-100 dark:border-dark-700 dark:bg-dark-950',
                !isActive &&
                    !isMuted &&
                    'border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900',
                !isLocked &&
                    !isMuted &&
                    'has-[>label:hover]:bg-blue-100 dark:has-[>label:hover]:bg-dark-700',
            )}
        >
            <label
                htmlFor={isComingSoon ? undefined : id}
                className={cn(
                    'group/preference grid grid-cols-[1fr_auto] gap-x-2 gap-y-0.5',
                    !isLocked && !isMuted && 'cursor-pointer',
                )}
            >
                <span
                    id={`${id}-title`}
                    className={cn(
                        'flex items-center gap-1.5 text-sm leading-5 font-semibold',
                        isMuted
                            ? 'text-gray-500 dark:text-dark-500'
                            : [
                                  isActive ? 'text-blue-600' : 'text-gray-900',
                                  'dark:text-dark-50',
                              ],
                    )}
                >
                    {Icon && (
                        <Icon
                            aria-hidden="true"
                            className={cn(
                                'size-4 shrink-0',
                                isMuted && 'text-gray-500 dark:text-dark-500',
                                isActive &&
                                    'text-blue-600 dark:text-dark-blue-500',
                                !isActive &&
                                    !isMuted &&
                                    'text-gray-700 dark:text-dark-200',
                            )}
                        />
                    )}
                    {title}
                </span>
                <span className="row-span-2 flex shrink-0 items-center gap-2 self-start pt-0.5">
                    {isComingSoon ? (
                        <span className="rounded border border-gray-300 bg-gray-200 px-1.5 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-gray-500 dark:border-dark-700 dark:bg-dark-900 dark:text-dark-500">
                            Coming soon
                        </span>
                    ) : (
                        <>
                            {isLocked && (
                                <span className="text-xs leading-4 font-medium text-blue-300 dark:text-dark-500">
                                    Always on
                                </span>
                            )}
                            <SettingsSwitch
                                id={id}
                                aria-labelledby={`${id}-title`}
                                isChecked={isEnabled && !isDisabled}
                                isLocked={isLocked}
                                isDisabled={isDisabled}
                                onClick={onToggle}
                            />
                        </>
                    )}
                </span>
                <span
                    className={cn(
                        'text-xs leading-4 sm:max-w-100',
                        isMuted
                            ? 'text-gray-500 dark:text-dark-500'
                            : 'text-gray-700 dark:text-dark-200',
                    )}
                >
                    {description}
                </span>
            </label>
            {!isMuted && children}
        </div>
    );
}
