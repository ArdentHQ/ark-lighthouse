import { useId, useState } from 'react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import InputError from '@/components/input-error';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatActivationDate, formatTimeUntil } from '@/lib/dates';
import { formatNumber } from '@/lib/utils';
import type { MilestoneActivation } from '@/types';

type ReleaseMilestoneFieldProperties = {
    milestones: MilestoneActivation[];
    value: number | null;
    onChange: (height: number | null) => void;
    error?: string;
};

type MilestoneOptionProperties = {
    milestone: MilestoneActivation;
};

const noMilestone = 'none';

const activationDayFormatter = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

function milestoneLabel(height: number): string {
    return `Height: ${formatNumber(height)}`;
}

function MilestoneOption({ milestone }: MilestoneOptionProperties) {
    return (
        <SelectItem
            value={String(milestone.height)}
            className="cursor-pointer rounded px-3 py-2 text-gray-900 transition-default focus:bg-gray-100 focus:text-gray-900 data-[state=checked]:bg-blue-100 *:[span]:last:flex-col *:[span]:last:items-start *:[span]:last:gap-0 [&>span:first-child]:hidden"
        >
            <span className="text-sm leading-5 font-medium">
                {milestoneLabel(milestone.height)}
            </span>
            <span className="text-xs leading-4 text-gray-700">
                {activationDayFormatter.format(new Date(milestone.activatesAt))}
            </span>
        </SelectItem>
    );
}

export function ReleaseMilestoneField({
    milestones,
    value,
    onChange,
    error,
}: ReleaseMilestoneFieldProperties) {
    const fieldId = useId();
    const [renderedAt] = useState(() => Date.now());
    const selected = milestones.find((milestone) => milestone.height === value);

    function handleValueChange(selectedValue: string): void {
        onChange(selectedValue === noMilestone ? null : Number(selectedValue));
    }

    return (
        <div className="flex flex-col">
            <div className="flex flex-col gap-2 rounded-t-xl border-x border-t border-gray-300 bg-white pt-2">
                <p className="px-4 text-sm leading-5 font-semibold text-gray-700">
                    Milestones{' '}
                    <span className="text-gray-500">
                        {selected === undefined ? 0 : 1}
                    </span>
                </p>
                <div className="flex flex-col gap-3 border-t border-gray-300 px-4 pt-3 pb-3">
                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor={fieldId}
                            className="text-sm leading-5 font-medium text-gray-700"
                        >
                            Add milestone
                        </label>
                        <Select
                            value={
                                selected === undefined
                                    ? noMilestone
                                    : String(selected.height)
                            }
                            onValueChange={handleValueChange}
                        >
                            <SelectTrigger
                                id={fieldId}
                                aria-invalid={error ? true : undefined}
                                className="h-11 w-full cursor-pointer rounded border-gray-400 bg-white pr-3 pl-4 text-base leading-6 text-gray-900 shadow-none transition-default hover:border-blue-400 focus-visible:border-blue-600 focus-visible:ring-3 focus-visible:ring-blue-200 aria-invalid:border-red-400 data-[size=default]:h-11 [&_svg]:mx-1.5 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100"
                            >
                                <SelectValue>
                                    {selected === undefined
                                        ? 'No milestone'
                                        : milestoneLabel(selected.height)}
                                </SelectValue>
                            </SelectTrigger>
                            <SelectContent className="rounded-lg border-gray-300 bg-white">
                                <SelectItem
                                    value={noMilestone}
                                    className="cursor-pointer rounded px-3 py-2 text-sm text-gray-700 transition-default focus:bg-gray-100 focus:text-gray-900 data-[state=checked]:bg-blue-100 [&>span:first-child]:hidden"
                                >
                                    No milestone
                                </SelectItem>
                                {milestones.map((milestone) => (
                                    <MilestoneOption
                                        key={milestone.height}
                                        milestone={milestone}
                                    />
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={error} />
                    </div>
                    {selected !== undefined && (
                        <dl className="flex items-center justify-between gap-4 text-sm leading-5">
                            <dt className="text-gray-700">
                                Estimated activation
                            </dt>
                            <dd className="flex items-center gap-2 font-semibold whitespace-nowrap text-gray-900">
                                {formatActivationDate(selected.activatesAt)} UTC
                                <span
                                    aria-hidden="true"
                                    className="h-3 w-px bg-gray-300"
                                />
                                {formatTimeUntil(
                                    selected.activatesAt,
                                    renderedAt,
                                )}
                            </dd>
                        </dl>
                    )}
                </div>
            </div>
            <p className="flex items-start gap-2 rounded-b-xl border-x border-b border-gray-300 bg-gray-100 px-4 pt-2 pb-3 text-xs leading-4 font-medium text-gray-700">
                <span className="flex shrink-0 pt-0.5">
                    <StatusWarningIcon
                        aria-hidden="true"
                        className="rotate-180"
                    />
                </span>
                The latest available milestone was selected automatically. You
                can change it if needed.
            </p>
        </div>
    );
}
