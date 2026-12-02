import type { CSSProperties } from 'react';
import { ExternalLink } from '@/components/external-link';
import { cn } from '@/lib/utils';
import type { NodeGuide } from '@/types';

type NodeGuidesProperties = {
    guides: NodeGuide[];
};

type NodeGuidesItemProperties = {
    guide: NodeGuide;
    isFirst: boolean;
    startsSecondColumn: boolean;
};

function NodeGuidesItem({
    guide,
    isFirst,
    startsSecondColumn,
}: NodeGuidesItemProperties) {
    return (
        <li
            className={cn(
                'border-gray-300 py-1.5 first:pt-0 last:pb-0 dark:border-dark-700',
                !isFirst && 'border-t',
                startsSecondColumn &&
                    'sm:border-t-0 sm:pt-0 md-lg:border-t md-lg:pt-1.5',
            )}
        >
            <ExternalLink href={guide.url} className="hover:underline">
                {guide.title}
            </ExternalLink>
        </li>
    );
}

export function NodeGuides({ guides }: NodeGuidesProperties) {
    const firstColumnLength = Math.ceil(guides.length / 2);

    return (
        <section
            aria-labelledby="node-guides-heading"
            className="flex flex-col gap-3 rounded-xl border border-gray-300 bg-white px-2 pt-3 pb-2 dark:border-dark-700 dark:bg-dark-900"
        >
            <div className="flex flex-col gap-0.5 px-4">
                <h2
                    id="node-guides-heading"
                    className="text-lg leading-7.5 font-semibold text-gray-900 dark:text-dark-50"
                >
                    Running a node
                </h2>
                <p className="text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                    Guides for running and updating your node.
                </p>
            </div>

            <ul
                style={
                    {
                        '--guide-rows': firstColumnLength,
                    } as CSSProperties
                }
                className="flex flex-col rounded-lg border border-gray-300 px-4 pt-3 pb-4 sm:grid sm:grid-flow-col sm:grid-cols-2 sm:grid-rows-[repeat(var(--guide-rows),auto)] sm:gap-x-4 md-lg:flex dark:border-dark-700"
            >
                {guides.map((guide, index) => (
                    <NodeGuidesItem
                        key={guide.url}
                        guide={guide}
                        isFirst={index === 0}
                        startsSecondColumn={index === firstColumnLength}
                    />
                ))}
            </ul>
        </section>
    );
}
