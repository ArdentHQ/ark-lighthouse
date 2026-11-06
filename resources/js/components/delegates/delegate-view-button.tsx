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
            className="-mx-2 -my-0.5"
        >
            View
        </DelegateActionButton>
    );
}
