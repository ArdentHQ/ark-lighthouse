import type { ComponentPropsWithoutRef } from 'react';
import { cn } from '@/lib/utils';

type SettingsSwitchProperties = Omit<
    ComponentPropsWithoutRef<'button'>,
    'role' | 'type'
> & {
    isChecked: boolean;
    isLocked?: boolean;
};

export function SettingsSwitch({
    isChecked,
    isLocked = false,
    className,
    ...props
}: SettingsSwitchProperties) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={isChecked}
            disabled={isLocked}
            className={cn(
                'relative inline-flex h-5 w-8.5 shrink-0 cursor-pointer rounded-full outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed',
                isLocked
                    ? 'bg-blue-200'
                    : isChecked
                      ? 'bg-blue-600'
                      : 'bg-gray-300',
                className,
            )}
            {...props}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'absolute top-0.5 left-0.5 size-4 rounded-full transition-transform duration-200',
                    isLocked ? 'bg-blue-100' : 'bg-white',
                    isChecked && 'translate-x-3.5',
                )}
            />
        </button>
    );
}
