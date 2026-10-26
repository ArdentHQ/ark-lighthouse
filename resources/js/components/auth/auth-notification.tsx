import type { ReactNode } from 'react';
import CheckCircleIcon from '@/../images/icons/check-circle.svg?react';
import CircleIcon from '@/../images/icons/circle.svg?react';
import RemoveIcon from '@/../images/icons/remove.svg?react';
import { cn } from '@/lib/utils';

type AuthNotificationProperties = {
    title: string;
    variant?: 'success' | 'error';
    children: ReactNode;
};

export function AuthNotification({
    title,
    variant = 'success',
    children,
}: AuthNotificationProperties) {
    const isError = variant === 'error';

    return (
        <div
            role={isError ? 'alert' : 'status'}
            className={cn(
                'flex flex-col gap-2 rounded-lg pb-2',
                isError ? 'bg-red-50' : 'bg-green-50',
            )}
        >
            <p
                className={cn(
                    'flex items-center gap-2 rounded-t-lg px-4 py-1 text-sm leading-5 font-semibold',
                    isError
                        ? 'bg-red-100 text-red-700'
                        : 'bg-green-100 text-green-700',
                )}
            >
                <span className="relative flex size-4 items-center justify-center">
                    {isError ? (
                        <>
                            <CircleIcon aria-hidden="true" />
                            <RemoveIcon
                                aria-hidden="true"
                                className="absolute"
                            />
                        </>
                    ) : (
                        <CheckCircleIcon
                            aria-hidden="true"
                            className="-scale-y-100"
                        />
                    )}
                </span>
                {title}
            </p>
            <p className="px-4 text-xs leading-4 text-gray-900">{children}</p>
        </div>
    );
}
