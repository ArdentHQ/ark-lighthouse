import type { ReactNode } from 'react';
import CheckCircleIcon from '@/../images/icons/check-circle.svg?react';
import CircleIcon from '@/../images/icons/circle.svg?react';
import CloseIcon from '@/../images/icons/close.svg?react';
import InfoOutlineIcon from '@/../images/icons/info-outline.svg?react';
import RemoveIcon from '@/../images/icons/remove.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { cn } from '@/lib/utils';

type NotificationVariant = 'success' | 'error' | 'info' | 'warning';

type NotificationProperties = {
    title: string;
    variant?: NotificationVariant;
    className?: string;
    onDismiss?: () => void;
    children: ReactNode;
};

const VARIANT_CLASS_NAMES: Record<
    NotificationVariant,
    { container: string; title: string; body: string; dismiss: string }
> = {
    success: {
        container: 'bg-green-50',
        title: 'bg-green-100 text-green-700',
        body: 'text-gray-900',
        dismiss: 'hover:bg-green-50',
    },
    error: {
        container: 'bg-red-50',
        title: 'bg-red-100 text-red-700',
        body: 'text-gray-900',
        dismiss: 'text-red-400 hover:bg-red-50',
    },
    info: {
        container: 'bg-blue-50',
        title: 'bg-blue-100 text-blue-700',
        body: 'text-gray-700',
        dismiss: 'hover:bg-blue-50',
    },
    warning: {
        container: 'bg-yellow-50',
        title: 'bg-yellow-100 text-yellow-900',
        body: 'text-gray-900',
        dismiss: 'hover:bg-yellow-50',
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
                'flex flex-col gap-2 overflow-hidden rounded pb-2',
                classNames.container,
                className,
            )}
        >
            <div
                className={cn(
                    'flex justify-between gap-2 rounded-t px-4 text-xs leading-4 font-medium sm:text-sm sm:leading-5 sm:font-semibold',
                    onDismiss === undefined
                        ? 'items-start py-1.5'
                        : 'items-center py-1',
                    classNames.title,
                )}
            >
                <p className="flex items-start gap-2">
                    <span className="flex shrink-0 pt-0.5">
                        <NotificationIcon variant={variant} />
                    </span>
                    {title}
                </p>
                {onDismiss !== undefined && (
                    <button
                        type="button"
                        onClick={onDismiss}
                        className={cn(
                            'flex shrink-0 cursor-pointer items-center rounded p-1 outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                            classNames.dismiss,
                        )}
                    >
                        <span className="flex size-4 items-center justify-center">
                            <CloseIcon
                                aria-hidden="true"
                                className="size-3.5 [&_path]:[stroke-width:1.6]"
                            />
                        </span>
                        <span className="sr-only">Dismiss</span>
                    </button>
                )}
            </div>
            <p className={cn('px-4 text-xs leading-4', classNames.body)}>
                {children}
            </p>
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
