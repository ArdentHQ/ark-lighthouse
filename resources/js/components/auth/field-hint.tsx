import type { ReactNode } from 'react';
import { useState } from 'react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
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
        <Tooltip open={isHovered || isFieldFocused} onOpenChange={setIsHovered}>
            <TooltipTrigger asChild>
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex size-4 items-center justify-center',
                        className,
                    )}
                >
                    {icon}
                </span>
            </TooltipTrigger>
            <TooltipContent
                side="top"
                className={cn('wrap-anywhere', contentClassName)}
            >
                {message}
            </TooltipContent>
        </Tooltip>
    );
}
