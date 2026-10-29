import * as TooltipPrimitive from '@radix-ui/react-tooltip';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { TooltipContent } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

type FieldHintProperties = {
    message: string;
    icon: ReactNode;
    isFieldFocused?: boolean;
    className?: string;
    contentClassName?: string;
};

export function FieldHint({
    message,
    icon,
    isFieldFocused = false,
    className,
    contentClassName,
}: FieldHintProperties) {
    const [isHovered, setIsHovered] = useState(false);

    return (
        <TooltipPrimitive.Root
            open={isHovered || isFieldFocused}
            onOpenChange={setIsHovered}
        >
            <TooltipPrimitive.Trigger asChild>
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex size-4 items-center justify-center',
                        className,
                    )}
                >
                    {icon}
                </span>
            </TooltipPrimitive.Trigger>
            <TooltipContent
                side="top"
                className={cn('wrap-anywhere', contentClassName)}
            >
                {message}
            </TooltipContent>
        </TooltipPrimitive.Root>
    );
}
