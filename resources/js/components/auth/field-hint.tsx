import * as TooltipPrimitive from '@radix-ui/react-tooltip';
import type { ReactNode } from 'react';
import { useState } from 'react';
import HintArrowIcon from '@/../images/icons/hint-arrow.svg?react';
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
            <TooltipPrimitive.Portal>
                <TooltipPrimitive.Content
                    side="top"
                    sideOffset={4}
                    className={cn(
                        'z-50 max-w-64 animate-in rounded-[5px] bg-gray-900 px-3 py-1 text-xs leading-4 wrap-anywhere text-gray-50 fade-in-0 zoom-in-95 data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95',
                        contentClassName,
                    )}
                >
                    {message}
                    <TooltipPrimitive.Arrow asChild width={10} height={6}>
                        <span className="-mt-px flex text-gray-900">
                            <HintArrowIcon />
                        </span>
                    </TooltipPrimitive.Arrow>
                </TooltipPrimitive.Content>
            </TooltipPrimitive.Portal>
        </TooltipPrimitive.Root>
    );
}
