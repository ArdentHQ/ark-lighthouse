import CheckIcon from '@/../images/icons/check.svg?react';
import { cn } from '@/lib/utils';

type CheckboxIndicatorProperties = {
    isChecked: boolean;
    isDisabled?: boolean;
    className?: string;
};

export function CheckboxIndicator({
    isChecked,
    isDisabled = false,
    className,
}: CheckboxIndicatorProperties) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex size-5 shrink-0 items-center justify-center rounded border-2',
                isChecked
                    ? 'border-blue-600 bg-blue-600 text-white'
                    : isDisabled
                      ? 'border-gray-300 bg-gray-200'
                      : 'border-gray-300 bg-white',
                className,
            )}
        >
            {isChecked && <CheckIcon />}
        </span>
    );
}
