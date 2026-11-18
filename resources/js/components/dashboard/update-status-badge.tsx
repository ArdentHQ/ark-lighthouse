import CheckIcon from '@/../images/icons/check.svg?react';

type UpdateStatusBadgeProperties = {
    isUpdated: boolean;
    updatedLabel?: string;
};

export function UpdateStatusBadge({
    isUpdated,
    updatedLabel = 'Updated',
}: UpdateStatusBadgeProperties) {
    if (!isUpdated) {
        return (
            <span className="shrink-0 rounded border border-gray-300 bg-gray-50 px-2 py-0.5 text-xs leading-4 font-semibold whitespace-nowrap text-gray-700 dark:border-dark-700 dark:bg-dark-900 dark:text-dark-200">
                Not updated
            </span>
        );
    }

    return (
        <span className="flex shrink-0 items-stretch text-xs leading-4 font-semibold whitespace-nowrap text-green-700 dark:text-green-500">
            <span className="flex items-center rounded-l border border-green-200 bg-green-100 p-1 dark:border-green-500 dark:bg-green-900">
                <CheckIcon aria-hidden="true" className="size-3" />
            </span>
            <span className="rounded-r border-y border-r border-green-200 bg-green-50 px-2 py-0.5 dark:border-green-500 dark:bg-transparent">
                {updatedLabel}
            </span>
        </span>
    );
}
