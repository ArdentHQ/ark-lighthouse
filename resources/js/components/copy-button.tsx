import { toast } from 'sonner';
import CopyIcon from '@/../images/icons/copy.svg?react';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';

type CopyButtonProperties = Omit<
    React.ComponentPropsWithoutRef<'button'>,
    'type' | 'onClick'
> & {
    value: string;
    successMessage: string;
};

export function CopyButton({
    value,
    successMessage,
    className,
    ...properties
}: CopyButtonProperties) {
    const [, copy] = useClipboard();

    const handleCopy = async () => {
        if (await copy(value)) {
            toast.success(successMessage);
        }
    };

    return (
        <button
            type="button"
            onClick={handleCopy}
            className={cn(
                'flex cursor-pointer rounded outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                className,
            )}
            {...properties}
        >
            <span className="flex size-4 items-center justify-center">
                <CopyIcon aria-hidden="true" className="-scale-x-100" />
            </span>
        </button>
    );
}
