import { cn } from '@/lib/utils';

type DelegateActionButtonProperties = React.ComponentPropsWithoutRef<'button'>;

export function DelegateActionButton({
    className,
    type = 'button',
    ...properties
}: DelegateActionButtonProperties) {
    return (
        <button
            type={type}
            className={cn(
                'cursor-pointer rounded px-2 py-0.5 text-sm leading-5 font-semibold text-blue-600 outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50 enabled:hover:bg-blue-200 enabled:hover:text-blue-700 disabled:cursor-not-allowed disabled:opacity-50',
                className,
            )}
            {...properties}
        />
    );
}
