import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type AuthButtonProperties = ComponentProps<typeof Button>;

export function AuthButton({ className, ...props }: AuthButtonProperties) {
    return (
        <Button
            className={cn(
                'h-auto w-full cursor-pointer rounded bg-blue-600 px-3 py-2 leading-5 font-semibold text-white shadow-none transition-default hover:bg-blue-700 disabled:pointer-events-auto disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-500 disabled:opacity-100',
                className,
            )}
            {...props}
        />
    );
}
