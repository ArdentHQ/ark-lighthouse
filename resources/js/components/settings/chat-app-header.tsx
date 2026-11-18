import { SettingsSwitch } from '@/components/settings/settings-switch';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

type ChatAppHeaderProperties = {
    titleId: string;
    title: string;
    description: string;
    isEnabled: boolean;
    isToggling: boolean;
    isSetUp: boolean;
    setUpHint: string;
    onToggle: () => void;
};

export const chatAppCardClassName = (isEnabled: boolean): string =>
    cn(
        'flex flex-col gap-3 rounded-lg border px-4 py-3 transition-default dark:border-dark-700',
        isEnabled
            ? 'border-blue-200 bg-gray-100 dark:bg-dark-950'
            : 'border-gray-300 bg-white dark:bg-dark-900',
    );

export function ChatAppHeader({
    titleId,
    title,
    description,
    isEnabled,
    isToggling,
    isSetUp,
    setUpHint,
    onToggle,
}: ChatAppHeaderProperties) {
    return (
        <div className="grid grid-cols-[1fr_auto] gap-x-2 gap-y-0.5">
            <span
                id={titleId}
                className={cn(
                    'text-sm leading-5 font-medium sm:text-base sm:leading-6 sm:font-semibold',
                    isEnabled ? 'text-blue-600' : 'text-gray-900',
                    'dark:text-dark-50',
                )}
            >
                {title}
            </span>
            {isSetUp ? (
                <SettingsSwitch
                    aria-labelledby={titleId}
                    isChecked={isEnabled}
                    disabled={isToggling}
                    onClick={onToggle}
                    className="row-span-2 self-start sm:mt-0.5"
                />
            ) : (
                <Tooltip>
                    <TooltipTrigger asChild>
                        <span
                            tabIndex={0}
                            className="row-span-2 inline-flex self-start rounded-full outline-none focus-visible:ring-3 focus-visible:ring-blue-600/50 sm:mt-0.5"
                        >
                            <SettingsSwitch
                                aria-labelledby={titleId}
                                isChecked={false}
                                disabled
                            />
                        </span>
                    </TooltipTrigger>
                    <TooltipContent>{setUpHint}</TooltipContent>
                </Tooltip>
            )}
            <span className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                {description}
            </span>
        </div>
    );
}
