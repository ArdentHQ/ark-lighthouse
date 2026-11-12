import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import CheckCircleIcon from '@/../images/icons/check-circle.svg?react';
import CircleIcon from '@/../images/icons/circle.svg?react';
import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import RemoveIcon from '@/../images/icons/remove.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { cn } from '@/lib/utils';

type NotificationVariant = 'success' | 'error' | 'info' | 'warning';

type NotificationProperties = {
    title: string;
    variant?: NotificationVariant;
    className?: string;
    /** Shows a close button in the title bar. */
    onDismiss?: () => void;
    children: ReactNode;
};

const VARIANT_CLASS_NAMES: Record<
    NotificationVariant,
    { container: string; title: string; body: string; dismiss: string }
> = {
    success: {
        container: 'bg-green-50 dark:bg-dark-800',
        title: 'bg-green-100 text-green-700 dark:bg-green-600 dark:text-green-50',
        body: 'text-gray-900 dark:text-dark-50',
        dismiss:
            'text-green-600 hover:bg-green-500 hover:text-white dark:text-green-200 dark:hover:bg-green-700 dark:hover:text-green-50',
    },
    error: {
        container: 'bg-red-50 dark:bg-dark-800',
        title: 'bg-red-100 text-red-700 dark:bg-red-400 dark:text-red-50',
        body: 'text-gray-900 dark:text-dark-50',
        dismiss:
            'text-red-400 hover:bg-red-400 hover:text-white dark:text-red-200 dark:hover:bg-red-600 dark:hover:text-red-50',
    },
    info: {
        container: 'bg-blue-50 dark:bg-dark-800',
        title: 'bg-blue-100 text-blue-700 dark:bg-dark-blue-700 dark:text-dark-blue-200',
        body: 'text-gray-900 dark:text-dark-50',
        dismiss:
            'text-blue-600 hover:bg-blue-300 hover:text-blue-700 dark:text-dark-blue-200 dark:hover:bg-dark-blue-500 dark:hover:text-dark-blue-50',
    },
    warning: {
        container: 'bg-yellow-50 dark:bg-dark-800',
        title: 'bg-yellow-100 text-yellow-900 dark:bg-yellow-300 dark:text-yellow-900',
        body: 'text-gray-900 dark:text-dark-50',
        dismiss:
            'hover:bg-yellow-700 hover:text-white dark:hover:bg-yellow-600 dark:hover:text-yellow-50',
    },
};

const VARIANT_ROLES: Record<
    NotificationVariant,
    'alert' | 'status' | undefined
> = {
    success: 'status',
    error: 'alert',
    info: undefined,
    warning: 'alert',
};

export function Notification({
    title,
    variant = 'success',
    className,
    onDismiss,
    children,
}: NotificationProperties) {
    const classNames = VARIANT_CLASS_NAMES[variant];

    return (
        <div
            role={VARIANT_ROLES[variant]}
            className={cn(
                'flex flex-col gap-2 rounded pb-2',
                classNames.container,
                className,
            )}
        >
            <p
                className={cn(
                    'flex items-start gap-2 rounded-t px-4 py-1.5 text-xs leading-4 font-medium sm:text-sm sm:leading-5 sm:font-semibold',
                    classNames.title,
                )}
            >
                <span className="flex shrink-0 pt-0.5">
                    <NotificationIcon variant={variant} />
                </span>
                <span className="flex-1">{title}</span>
                {onDismiss && (
                    <button
                        type="button"
                        onClick={onDismiss}
                        aria-label="Dismiss"
                        className={cn(
                            '-m-1 flex shrink-0 cursor-pointer rounded p-1 outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 sm:-mt-0.5',
                            classNames.dismiss,
                        )}
                    >
                        <X aria-hidden="true" className="size-4" />
                    </button>
                )}
            </p>
            <div className={cn('px-4 text-xs leading-4', classNames.body)}>
                {children}
            </div>
        </div>
    );
}

function NotificationIcon({ variant }: { variant: NotificationVariant }) {
    switch (variant) {
        case 'success':
            return (
                <CheckCircleIcon
                    aria-hidden="true"
                    className="size-4 -scale-y-100"
                />
            );
        case 'error':
            return (
                <span className="relative flex size-4 items-center justify-center">
                    <CircleIcon aria-hidden="true" />
                    <RemoveIcon aria-hidden="true" className="absolute" />
                </span>
            );
        case 'info':
            return <InfoOutlineIcon aria-hidden="true" className="size-4" />;
        case 'warning':
            return <StatusWarningIcon aria-hidden="true" className="size-4" />;
    }
}
