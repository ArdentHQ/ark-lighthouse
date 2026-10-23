import { Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

type AuthLinkProperties = ComponentProps<typeof Link>;

export function AuthLink({ className, ...props }: AuthLinkProperties) {
    return (
        <Link
            className={cn(
                'rounded font-medium text-blue-600 outline-none transition-default hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50',
                className,
            )}
            {...props}
        />
    );
}
