import { useId, useRef, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type ReleaseTimelineTab = 'milestones' | 'earlier-releases';

type ReleaseTimelineTabsProperties = {
    milestones: ReactNode;
    earlierReleases: ReactNode;
};

type ReleaseTimelineTabButtonProperties = {
    tab: ReleaseTimelineTab;
    isSelected: boolean;
    idPrefix: string;
    buttonRef: (button: HTMLButtonElement | null) => void;
    onSelect: (tab: ReleaseTimelineTab) => void;
    onKeyDown: (event: KeyboardEvent<HTMLButtonElement>) => void;
};

type ReleaseTimelinePanelProperties = {
    tab: ReleaseTimelineTab;
    isSelected: boolean;
    idPrefix: string;
    children: ReactNode;
};

const tabs: ReleaseTimelineTab[] = ['milestones', 'earlier-releases'];

const tabLabels: Record<ReleaseTimelineTab, string> = {
    milestones: 'Milestones',
    'earlier-releases': 'Earlier Releases',
};

function ReleaseTimelineTabButton({
    tab,
    isSelected,
    idPrefix,
    buttonRef,
    onSelect,
    onKeyDown,
}: ReleaseTimelineTabButtonProperties) {
    return (
        <button
            ref={buttonRef}
            type="button"
            role="tab"
            id={`${idPrefix}-${tab}-tab`}
            aria-controls={`${idPrefix}-${tab}-panel`}
            aria-selected={isSelected}
            tabIndex={isSelected ? 0 : -1}
            onClick={() => onSelect(tab)}
            onKeyDown={onKeyDown}
            className={cn(
                'flex-1 cursor-pointer rounded px-2 py-1 text-sm leading-5 font-semibold whitespace-nowrap outline-none transition-default focus-visible:ring-3 focus-visible:ring-blue-600/50',
                isSelected
                    ? 'bg-white text-gray-900 dark:bg-dark-900 dark:text-dark-50'
                    : 'text-gray-700 hover:text-gray-900 dark:text-dark-200 dark:hover:text-dark-50',
            )}
        >
            {tabLabels[tab]}
        </button>
    );
}

function ReleaseTimelinePanel({
    tab,
    isSelected,
    idPrefix,
    children,
}: ReleaseTimelinePanelProperties) {
    return (
        <div
            role="tabpanel"
            id={`${idPrefix}-${tab}-panel`}
            aria-labelledby={`${idPrefix}-${tab}-tab`}
            className={cn('sm:contents', !isSelected && 'max-sm:hidden')}
        >
            {children}
        </div>
    );
}

/**
 * Phones show one of the two cards at a time behind a tab switch; wider
 * screens show both cards stacked and hide the switch.
 */
export function ReleaseTimelineTabs({
    milestones,
    earlierReleases,
}: ReleaseTimelineTabsProperties) {
    const [selectedTab, setSelectedTab] =
        useState<ReleaseTimelineTab>('milestones');
    const tabButtons = useRef<
        Partial<Record<ReleaseTimelineTab, HTMLButtonElement>>
    >({});
    const idPrefix = useId();

    function handleTabKeyDown(event: KeyboardEvent<HTMLButtonElement>): void {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
            return;
        }

        event.preventDefault();

        const step = event.key === 'ArrowRight' ? 1 : -1;
        const nextTab =
            tabs[
                (tabs.indexOf(selectedTab) + step + tabs.length) % tabs.length
            ];

        setSelectedTab(nextTab);
        tabButtons.current[nextTab]?.focus();
    }

    return (
        <div className="flex flex-col gap-3 border-y border-gray-300 bg-white px-6 py-4 sm:gap-2 sm:border-0 sm:bg-transparent sm:p-0 dark:border-dark-700 dark:bg-dark-900 dark:sm:bg-transparent">
            <div
                role="tablist"
                aria-label="Release timeline"
                className="flex gap-1 rounded-lg bg-gray-200 p-1 sm:hidden dark:bg-dark-950"
            >
                {tabs.map((tab) => (
                    <ReleaseTimelineTabButton
                        key={tab}
                        tab={tab}
                        isSelected={tab === selectedTab}
                        idPrefix={idPrefix}
                        buttonRef={(button) => {
                            if (button !== null) {
                                tabButtons.current[tab] = button;
                            }
                        }}
                        onSelect={setSelectedTab}
                        onKeyDown={handleTabKeyDown}
                    />
                ))}
            </div>

            <ReleaseTimelinePanel
                tab="milestones"
                isSelected={selectedTab === 'milestones'}
                idPrefix={idPrefix}
            >
                {milestones}
            </ReleaseTimelinePanel>

            <ReleaseTimelinePanel
                tab="earlier-releases"
                isSelected={selectedTab === 'earlier-releases'}
                idPrefix={idPrefix}
            >
                {earlierReleases}
            </ReleaseTimelinePanel>
        </div>
    );
}
