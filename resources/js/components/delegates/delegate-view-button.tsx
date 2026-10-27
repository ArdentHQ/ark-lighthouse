import { DelegateActionButton } from '@/components/delegates/delegate-action-button';

type DelegateViewButtonProperties = {
    username: string;
};

export function DelegateViewButton({ username }: DelegateViewButtonProperties) {
    return (
        <DelegateActionButton
            aria-label={`View ${username}`}
            disabled
            className="-mx-2 -my-0.5"
        >
            View
        </DelegateActionButton>
    );
}
