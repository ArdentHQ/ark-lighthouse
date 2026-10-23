import type { ReactNode } from 'react';
import CheckCircleIcon from '@/../images/icons/check-circle.svg?react';

type AuthNotificationProperties = {
    title: string;
    children: ReactNode;
};

export function AuthNotification({
    title,
    children,
}: AuthNotificationProperties) {
    return (
        <div
            role="status"
            className="flex flex-col gap-2 rounded-lg bg-green-50 pb-2"
        >
            <p className="flex items-center gap-2 rounded-t-lg bg-green-100 px-4 py-1 text-sm leading-5 font-semibold text-green-700">
                <span className="flex size-4 items-center justify-center">
                    <CheckCircleIcon
                        aria-hidden="true"
                        className="-scale-y-100"
                    />
                </span>
                {title}
            </p>
            <p className="px-4 text-xs leading-4 text-gray-900">{children}</p>
        </div>
    );
}
