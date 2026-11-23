import { useId, useState } from 'react';
import type { ReactNode } from 'react';
import AddIcon from '@/../images/icons/add.svg?react';
import OptionsIcon from '@/../images/icons/options.svg?react';
import RefreshIcon from '@/../images/icons/refresh.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { Label } from '@/components/form/label';
import InputError from '@/components/input-error';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatActivationDate, formatTimeUntil } from '@/lib/dates';
import { cn, formatNumber } from '@/lib/utils';
import type { MilestoneActivation } from '@/types';

type ReleaseMilestoneFieldProperties = {
    milestones: MilestoneActivation[];
    value: number[];
    onChange: (heights: number[]) => void;
    onRefresh: () => void;
    isRefreshing: boolean;
    error?: string;
};

type RefreshMilestonesButtonProperties = {
    onClick: () => void;
    isRefreshing: boolean;
};

type MilestoneSelectProperties = {
    id: string;
    milestones: MilestoneActivation[];
    value: number | null;
    linkedHeights: number[];
    placeholder: string;
    allowNone?: boolean;
    onChange: (height: number | null) => void;
    error?: string;
};

type MilestoneOptionProperties = {
    milestone: MilestoneActivation;
    isLinked: boolean;
};

type ActivationEstimateProperties = {
    milestone: MilestoneActivation | undefined;
};

type LinkedMilestoneRowProperties = {
    milestone: MilestoneActivation;
    position: number;
    onRemove: (height: number) => void;
};

type LinkAnotherMilestoneButtonProperties = {
    onClick: () => void;
};

type LinkButtonProperties = {
    onClick: () => void;
    disabled?: boolean;
    children: ReactNode;
};

const noMilestone = 'none';

const activationDayFormatter = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

const itemClassName =
    'cursor-pointer rounded-lg px-3 py-2 font-medium text-gray-700 transition-default focus:bg-gray-100 data-[disabled]:bg-gray-100 data-[disabled]:opacity-100 data-[state=checked]:bg-blue-100 dark:text-dark-200 dark:focus:bg-dark-800 dark:data-[disabled]:bg-dark-800 dark:data-[state=checked]:bg-dark-blue-800 *:[span]:last:flex-col *:[span]:last:items-start [&>span:first-child]:hidden';

function milestoneLabel(height: number): string {
    return `Height: ${formatNumber(height)}`;
}

function MilestoneOption({ milestone, isLinked }: MilestoneOptionProperties) {
    return (
        <SelectItem
            value={String(milestone.height)}
            disabled={isLinked}
            className={`${itemClassName} *:[span]:last:gap-1`}
        >
            <span
                className={
                    isLinked
                        ? 'text-sm leading-5 text-gray-500 dark:text-dark-500'
                        : 'text-sm leading-5 text-gray-900 dark:text-dark-50'
                }
            >
                {milestoneLabel(milestone.height)}
            </span>
            <span className="text-xs leading-4 text-gray-500 dark:text-dark-200">
                {activationDayFormatter.format(new Date(milestone.activatesAt))}
            </span>
            {isLinked && (
                <span className="absolute top-2 right-3 hidden text-sm leading-5 text-gray-500 sm:inline dark:text-dark-500">
                    Already added
                </span>
            )}
        </SelectItem>
    );
}

function MilestoneSelect({
    id,
    milestones,
    value,
    linkedHeights,
    placeholder,
    allowNone = false,
    onChange,
    error,
}: MilestoneSelectProperties) {
    function handleValueChange(selectedValue: string): void {
        onChange(selectedValue === noMilestone ? null : Number(selectedValue));
    }

    return (
        <Select
            value={
                value === null ? (allowNone ? noMilestone : '') : String(value)
            }
            onValueChange={handleValueChange}
        >
            <SelectTrigger
                id={id}
                aria-invalid={error ? true : undefined}
                className="h-11 w-full cursor-pointer rounded border-gray-400 bg-white pr-3 pl-4 text-sm leading-5 text-gray-900 shadow-none transition-default hover:border-blue-400 focus-visible:border-blue-600 focus-visible:ring-3 focus-visible:ring-blue-200 aria-invalid:border-red-400 data-[placeholder]:text-gray-500 data-[size=default]:h-11 sm:text-base sm:leading-6 dark:border-dark-500 dark:bg-dark-900 dark:text-dark-50 dark:hover:border-dark-blue-600 dark:hover:bg-dark-900 dark:focus-visible:border-dark-blue-500 dark:focus-visible:ring-dark-blue-700 dark:aria-invalid:border-red-400 dark:data-[placeholder]:text-dark-500 [&_svg]:mx-1.5 [&_svg]:size-3 [&_svg]:text-gray-700 [&_svg]:opacity-100 dark:[&_svg]:text-dark-200"
            >
                <SelectValue placeholder={placeholder}>
                    {value === null ? placeholder : milestoneLabel(value)}
                </SelectValue>
            </SelectTrigger>
            <SelectContent className="rounded-lg border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900">
                {milestones.map((milestone) => (
                    <MilestoneOption
                        key={milestone.height}
                        milestone={milestone}
                        isLinked={
                            milestone.height !== value &&
                            linkedHeights.includes(milestone.height)
                        }
                    />
                ))}
                {allowNone && (
                    <SelectItem
                        value={noMilestone}
                        className={`${itemClassName} *:[span]:last:gap-1`}
                    >
                        <span className="text-sm leading-5">No milestone</span>
                        <span className="text-xs leading-4">
                            Don't link a milestone to this release
                        </span>
                    </SelectItem>
                )}
            </SelectContent>
        </Select>
    );
}

function ActivationEstimate({ milestone }: ActivationEstimateProperties) {
    const [renderedAt] = useState(() => Date.now());

    return (
        <dl className="flex items-center justify-between gap-4 text-xs leading-4 font-medium sm:text-sm sm:leading-5 sm:font-normal">
            <dt className="text-gray-700 dark:text-dark-200">
                <span className="sm:hidden">Activation</span>
                <span className="hidden sm:inline">Estimated activation</span>
            </dt>
            {milestone === undefined ? (
                <dd className="text-gray-500 sm:font-medium dark:text-dark-500">
                    N/A
                </dd>
            ) : (
                <dd className="flex items-center gap-2 whitespace-nowrap text-gray-900 sm:font-semibold dark:text-dark-50">
                    {formatActivationDate(milestone.activatesAt)} UTC
                    <span
                        aria-hidden="true"
                        className="h-3 w-px bg-gray-300 dark:bg-dark-700"
                    />
                    {formatTimeUntil(milestone.activatesAt, renderedAt)}
                </dd>
            )}
        </dl>
    );
}

function LinkButton({
    onClick,
    disabled = false,
    children,
}: LinkButtonProperties) {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            className="flex cursor-pointer items-center gap-1.5 self-end rounded px-2 py-0.5 text-xs leading-4 font-semibold text-blue-600 outline-none transition-default hover:bg-blue-100 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:text-gray-500 disabled:hover:bg-transparent sm:gap-2 sm:text-sm sm:leading-5 dark:text-dark-blue-400 dark:hover:bg-dark-blue-800 dark:disabled:text-dark-500"
        >
            {children}
        </button>
    );
}

function LinkAnotherMilestoneButton({
    onClick,
}: LinkAnotherMilestoneButtonProperties) {
    return (
        <LinkButton onClick={onClick}>
            <span className="flex size-3 items-center justify-center sm:size-4 [&_svg]:size-2.5 sm:[&_svg]:size-auto">
                <AddIcon aria-hidden="true" />
            </span>
            Link another milestone
        </LinkButton>
    );
}

function RefreshMilestonesButton({
    onClick,
    isRefreshing,
}: RefreshMilestonesButtonProperties) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    onClick={onClick}
                    disabled={isRefreshing}
                    aria-label="Refresh milestones"
                    className="flex size-6 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:text-gray-500 disabled:hover:bg-transparent dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50 dark:disabled:text-dark-500"
                >
                    <RefreshIcon
                        aria-hidden="true"
                        className={cn('size-4', isRefreshing && 'animate-spin')}
                    />
                </button>
            </TooltipTrigger>
            <TooltipContent>Refresh milestones</TooltipContent>
        </Tooltip>
    );
}

function PrimaryBadge() {
    return (
        <span className="rounded border border-blue-200 bg-blue-100 px-1.5 py-0.5 text-xs leading-4 font-semibold text-blue-600 dark:border-dark-blue-700 dark:bg-dark-blue-800 dark:text-dark-blue-400">
            Primary
        </span>
    );
}

function LinkedMilestoneRow({
    milestone,
    position,
    onRemove,
}: LinkedMilestoneRowProperties) {
    return (
        <li className="flex flex-col gap-1.75 border-t border-gray-300 px-4 py-3 dark:border-dark-700">
            <div className="flex items-center justify-between gap-4">
                <div className="flex items-center gap-2">
                    <span className="flex min-w-5.5 justify-center rounded border border-gray-300 bg-gray-100 px-1.5 py-0.5 text-xs leading-4 font-semibold text-gray-700 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-200">
                        {position}
                    </span>
                    <span className="text-sm leading-5 font-medium text-gray-900 dark:text-dark-50">
                        {milestoneLabel(milestone.height)}
                    </span>
                </div>
                <div className="flex items-center gap-3">
                    {position === 1 && (
                        <span className="hidden items-center gap-3 sm:flex">
                            <PrimaryBadge />
                            <span
                                aria-hidden="true"
                                className="h-4 w-px bg-gray-300 dark:bg-dark-700"
                            />
                        </span>
                    )}
                    <DropdownMenu>
                        <DropdownMenuTrigger className="flex size-6 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50">
                            <OptionsIcon aria-hidden="true" />
                            <span className="sr-only">
                                Options for {milestoneLabel(milestone.height)}
                            </span>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            className="rounded-lg border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900"
                        >
                            <DropdownMenuItem
                                onSelect={() => onRemove(milestone.height)}
                                className="cursor-pointer rounded px-3 py-2 text-sm leading-5 font-medium text-gray-900 focus:bg-gray-100 focus:text-gray-900 dark:text-dark-200 dark:focus:bg-dark-800 dark:focus:text-dark-50"
                            >
                                Remove
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
            <div className="flex items-center gap-2">
                <p className="text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                    {formatActivationDate(milestone.activatesAt)} UTC
                </p>
                {position === 1 && (
                    <span className="flex items-center gap-2 sm:hidden">
                        <span
                            aria-hidden="true"
                            className="h-3 w-px bg-gray-300 dark:bg-dark-700"
                        />
                        <PrimaryBadge />
                    </span>
                )}
            </div>
        </li>
    );
}

export function ReleaseMilestoneField({
    milestones,
    value,
    onChange,
    onRefresh,
    isRefreshing,
    error,
}: ReleaseMilestoneFieldProperties) {
    const terms = useNetworkTerms();
    const fieldId = useId();
    const [isLinking, setIsLinking] = useState(false);
    const [pendingHeight, setPendingHeight] = useState<number | null>(null);

    const linked = milestones.filter((milestone) =>
        value.includes(milestone.height),
    );
    const hasUnlinked = linked.length < milestones.length;
    const isListed = linked.length > 1 || isLinking;
    const pending = milestones.find(
        (milestone) => milestone.height === pendingHeight,
    );
    const hint =
        milestones.length === 0
            ? 'No upcoming milestones found. Refresh to check for newly added ones.'
            : isListed
              ? `The first upcoming milestone is shown on the ${terms.singular} dashboard. After it activates, the next milestone becomes primary.`
              : 'The next upcoming milestone was selected automatically. You can change it if needed.';

    function handleSingleChange(height: number | null): void {
        onChange(height === null ? [] : [height]);
    }

    function handleRemove(height: number): void {
        onChange(value.filter((linkedHeight) => linkedHeight !== height));
    }

    function handleLink(): void {
        if (pendingHeight === null) {
            return;
        }

        onChange([...value, pendingHeight].sort((a, b) => a - b));
        setPendingHeight(null);
        setIsLinking(false);
    }

    return (
        <div className="flex flex-col">
            <div className="flex flex-col gap-2 rounded-t-lg border-x border-t border-gray-300 bg-white pt-2 sm:rounded-t-xl dark:border-dark-700 dark:bg-dark-900">
                <div className="-mb-0.5 flex items-center justify-between gap-4 px-4">
                    <p className="text-sm leading-5 font-semibold text-gray-700 dark:text-dark-200">
                        Milestones{' '}
                        <span className="text-gray-500 dark:text-dark-500">
                            {linked.length}
                        </span>
                    </p>
                    <RefreshMilestonesButton
                        onClick={onRefresh}
                        isRefreshing={isRefreshing}
                    />
                </div>
                {isListed && (
                    <ol>
                        {linked.map((milestone, index) => (
                            <LinkedMilestoneRow
                                key={milestone.height}
                                milestone={milestone}
                                position={index + 1}
                                onRemove={handleRemove}
                            />
                        ))}
                    </ol>
                )}
                {isLinking ? (
                    <div className="flex flex-col gap-3 border-t border-gray-300 px-4 py-3 dark:border-dark-700">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={fieldId}>Add milestone</Label>
                            <MilestoneSelect
                                id={fieldId}
                                milestones={milestones}
                                value={pendingHeight}
                                linkedHeights={value}
                                placeholder="Select milestone"
                                onChange={setPendingHeight}
                            />
                        </div>
                        <ActivationEstimate milestone={pending} />
                        <LinkButton
                            onClick={handleLink}
                            disabled={pending === undefined}
                        >
                            Save
                        </LinkButton>
                    </div>
                ) : isListed ? (
                    hasUnlinked && (
                        <div className="flex flex-col border-t border-gray-300 px-4 py-3 dark:border-dark-700">
                            <LinkAnotherMilestoneButton
                                onClick={() => setIsLinking(true)}
                            />
                        </div>
                    )
                ) : (
                    <div className="flex flex-col gap-3 border-t border-gray-300 px-4 py-3 dark:border-dark-700">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor={fieldId}>Add milestone</Label>
                            <MilestoneSelect
                                id={fieldId}
                                milestones={milestones}
                                value={linked[0]?.height ?? null}
                                linkedHeights={value}
                                placeholder="No milestone"
                                allowNone
                                onChange={handleSingleChange}
                                error={error}
                            />
                        </div>
                        {linked[0] !== undefined && (
                            <ActivationEstimate milestone={linked[0]} />
                        )}
                        {linked[0] !== undefined && hasUnlinked && (
                            <LinkAnotherMilestoneButton
                                onClick={() => setIsLinking(true)}
                            />
                        )}
                    </div>
                )}
            </div>
            <p className="flex items-start gap-2 rounded-b-lg border-x border-b border-gray-300 bg-gray-100 px-4 pt-2 pb-3 text-xs leading-4 font-medium text-gray-700 sm:rounded-b-xl dark:border-dark-700 dark:bg-dark-950 dark:text-dark-200">
                <span className="flex shrink-0 pt-0.5">
                    <StatusWarningIcon
                        aria-hidden="true"
                        className="rotate-180"
                    />
                </span>
                {hint}
            </p>
            <InputError message={error} className="mt-1" />
        </div>
    );
}
