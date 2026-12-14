import NoNotificationsDarkIllustration from '@/../images/no-notifications-dark.svg?react';
import NoNotificationsIllustration from '@/../images/no-notifications.svg?react';

export function NotificationsEmptyState() {
    return (
        <div className="flex flex-col items-center gap-3 text-center">
            <NoNotificationsIllustration
                aria-hidden="true"
                className="dark:hidden"
            />
            <NoNotificationsDarkIllustration
                aria-hidden="true"
                className="hidden dark:block"
            />
            <div className="flex flex-col gap-0.5">
                <p className="text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                    No notifications yet
                </p>
                <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                    New notifications will appear here.
                </p>
            </div>
        </div>
    );
}
