import { cn } from '@/lib/utils';

type DelegateActionButtonProperties = React.ComponentPropsWithoutRef<'button'>;

export const delegateActionClassName =
    'cursor-pointer rounded px-2 py-0.5 text-sm leading-5 font-semibold text-blue-600 outline-none transition-default hover:bg-blue-200 hover:text-blue-700 focus-visible:ring-3 focus-visible:ring-blue-600/50';

export function DelegateActionButton({
    className,
    type = 'button',
    ...properties
}: DelegateActionButtonProperties) {
    return (
        <button
            type={type}
            className={cn(delegateActionClassName, className)}
            {...properties}
        />
    );
}
