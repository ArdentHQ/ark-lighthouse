import { DelegateActionButton } from '@/components/delegates/delegate-action-button';

type DelegateViewButtonProperties = {
    username: string;
    onClick?: () => void;
};

export function DelegateViewButton({
    username,
    onClick,
}: DelegateViewButtonProperties) {
    return (
        <DelegateActionButton
            aria-label={`View ${username}`}
            onClick={onClick}
            disabled={onClick === undefined}
            className="-mx-2 -my-0.5"
        >
            View
        </DelegateActionButton>
    );
}
