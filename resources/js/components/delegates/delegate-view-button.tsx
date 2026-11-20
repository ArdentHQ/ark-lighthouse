import { DelegateActionButton } from '@/components/delegates/delegate-action-button';

type DelegateViewButtonProperties = {
    name: string;
    onClick?: () => void;
};

export function DelegateViewButton({
    name,
    onClick,
}: DelegateViewButtonProperties) {
    return (
        <DelegateActionButton
            aria-label={`View ${name}`}
            onClick={onClick}
            disabled={onClick === undefined}
            className="-mx-2 -my-0.5 dark:not-disabled:hover:bg-transparent dark:not-disabled:hover:text-dark-blue-500 dark:not-disabled:hover:underline"
        >
            View
        </DelegateActionButton>
    );
}
