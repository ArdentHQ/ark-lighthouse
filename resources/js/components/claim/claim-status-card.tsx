import type { ReactNode } from 'react';

type ClaimStatusCardProperties = {
    title: string;
    description: ReactNode;
    illustration: string;
    actions: ReactNode;
    footer?: ReactNode;
};

/**
 * Card that reports where the claim stands, with an illustration beside the
 * text and the next actions below it.
 */
export function ClaimStatusCard({
    title,
    description,
    illustration,
    actions,
    footer,
}: ClaimStatusCardProperties) {
    return (
        <div className="flex flex-col overflow-hidden rounded-lg border border-gray-300 bg-white">
            <div className="relative isolate flex flex-col gap-4 p-4 sm:min-h-31.5">
                <div className="relative z-10 flex flex-col gap-1 sm:max-w-90 md-lg:max-w-115">
                    <h3 className="text-lg leading-7.5 font-semibold text-gray-900">
                        {title}
                    </h3>
                    <p className="text-sm leading-5 text-gray-700">
                        {description}
                    </p>
                </div>
                <img
                    src={illustration}
                    alt=""
                    width={226}
                    height={102}
                    className="-mr-4 -mb-4 self-end max-sm:h-19.5 max-sm:w-42.5 sm:absolute sm:right-0 sm:bottom-0 sm:m-0"
                />
            </div>

            <div className="flex flex-col gap-4 border-t border-gray-300 px-4 py-3">
                {actions}
            </div>

            {footer && (
                <div className="bg-gray-200 px-4 py-2 text-xs leading-4 font-medium text-gray-700 sm:text-right">
                    {footer}
                </div>
            )}
        </div>
    );
}
