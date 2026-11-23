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
    onToggle,
    children,
}: NotificationPreferenceRowProperties) {
    return (
        <div
            className={cn(
                'flex flex-col gap-2 border px-4 py-3 transition-default not-first:-mt-px first:rounded-t-xl first:pt-4 last:rounded-b-xl last:pb-4',
                isEnabled
                    ? 'relative border-blue-200 bg-gray-100 dark:border-dark-700 dark:bg-dark-950'
                    : 'border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900',
                !isLocked && 'dark:has-[>label:hover]:bg-dark-700',
            )}
        >
            <label
                htmlFor={id}
                className={cn(
                    'group/preference grid grid-cols-[1fr_auto] gap-x-2 gap-y-0.5',
                    !isLocked && 'cursor-pointer',
                )}
            >
                <span
                    id={`${id}-title`}
                    className={cn(
                        'flex items-center gap-1.5 text-sm leading-5 font-semibold',
                        isEnabled ? 'text-blue-600' : 'text-gray-900',
                        'dark:text-dark-50',
                    )}
                >
                    {Icon && (
                        <Icon
                            aria-hidden="true"
                            className={cn(
                                'size-4 shrink-0',
                                isEnabled
                                    ? 'text-blue-600 dark:text-dark-50'
                                    : 'text-gray-700 dark:text-dark-200',
                            )}
                        />
                    )}
                    {title}
                </span>
                <span className="row-span-2 flex shrink-0 items-center gap-2 self-start pt-0.5">
                    {isLocked && (
                        <span className="text-xs leading-4 font-medium text-blue-300 dark:text-dark-500">
                            Always on
                        </span>
                    )}
                    <SettingsSwitch
                        id={id}
                        aria-labelledby={`${id}-title`}
                        isChecked={isEnabled}
                        isLocked={isLocked}
                        onClick={onToggle}
                    />
                </span>
                <span className="text-xs leading-4 text-gray-700 sm:max-w-100 dark:text-dark-200">
                    {description}
                </span>
            </label>
            {children}
        </div>
    );
}
