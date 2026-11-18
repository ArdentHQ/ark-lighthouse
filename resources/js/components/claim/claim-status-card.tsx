import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type ClaimStatusCardProperties = {
    title: string;
    description: ReactNode;
    illustration: string;
    darkIllustration: string;
    actions: ReactNode;
};

const illustrationClassName =
    '-mr-4 -mb-4 self-end max-sm:h-19.5 max-sm:w-42.5 sm:absolute sm:right-0 sm:bottom-0 sm:m-0';

/**
 * Card that reports where the claim stands, with an illustration beside the
 * text and the next actions below it.
 */
export function ClaimStatusCard({
    title,
    description,
    illustration,
    darkIllustration,
    actions,
}: ClaimStatusCardProperties) {
    return (
        <div className="flex flex-col overflow-hidden rounded-lg border border-gray-300 bg-white dark:border-dark-700 dark:bg-dark-900">
            <div className="relative isolate flex flex-col gap-4 p-4 sm:min-h-31.5">
                <div className="relative z-10 flex flex-col gap-1 sm:max-w-90 md-lg:max-w-115">
                    <h3 className="text-lg leading-7.5 font-semibold text-gray-900 dark:text-dark-50">
                        {title}
                    </h3>
                    <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                        {description}
                    </p>
                </div>
                <img
                    src={illustration}
                    alt=""
                    width={226}
                    height={102}
                    className={cn(illustrationClassName, 'dark:hidden')}
                />
                <img
                    src={darkIllustration}
                    alt=""
                    width={226}
                    height={102}
                    className={cn(illustrationClassName, 'hidden dark:block')}
                />
            </div>

            <div className="flex flex-col gap-4 border-t border-gray-300 px-4 py-3 dark:border-dark-700">
                {actions}
            </div>
        </div>
    );
}
