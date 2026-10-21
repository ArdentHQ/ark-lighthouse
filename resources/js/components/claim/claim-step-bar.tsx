import checkDoubleIcon from '@/../images/icons/check-double.svg';
import { cn } from '@/lib/utils';

type ClaimStepBarProperties = {
    number: number;
    title: string;
    isCompleted?: boolean;
};

/**
 * Collapsed row for a claim step that is either already done or not reached yet.
 */
export function ClaimStepBar({
    number,
    title,
    isCompleted = false,
}: ClaimStepBarProperties) {
    return (
        <div
            className={cn(
                'flex items-center justify-center gap-2 border px-6 py-2 text-sm leading-5 font-semibold max-sm:-mx-6 sm:rounded-xl',
                isCompleted
                    ? 'border-green-100 bg-green-50 text-green-700'
                    : 'border-gray-200 bg-gray-100 text-gray-500',
            )}
        >
            {isCompleted && (
                <img src={checkDoubleIcon} alt="" width={16} height={16} />
            )}
            <span>Step {number}.</span>
            <span>{title}</span>
            {isCompleted && <span className="sr-only">(completed)</span>}
        </div>
    );
}
