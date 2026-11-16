import claimDelegateShieldDark from '@/../images/claim-delegate-shield-dark.svg';
import claimDelegateShieldSmall from '@/../images/claim-delegate-shield-sm.svg';
import claimDelegateShield from '@/../images/claim-delegate-shield.svg';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { cn } from '@/lib/utils';
import type { NetworkTerms } from '@/types';

type ClaimDelegateStep = {
    number: string;
    title: string;
    description: string;
};

type ClaimDelegateStepItemProperties = {
    step: ClaimDelegateStep;
};

const shieldClassName =
    'pointer-events-none absolute -top-[12.75px] right-[4.75px] hidden md:-top-5.75 md:right-1 lg:-top-10.75';

function buildSteps(terms: NetworkTerms): ClaimDelegateStep[] {
    return [
        {
            number: '01',
            title: `Find your ${terms.singular}`,
            description: `Search the list below and select the ${terms.singular} you operate.`,
        },
        {
            number: '02',
            title: 'Confirm ownership',
            description:
                'Sign a one-time message in ARK Vault. This does not create a transaction or give us access to your funds.',
        },
        {
            number: '03',
            title: 'Set up notifications',
            description: `Add your email to receive ${terms.singular} updates and important alerts.`,
        },
    ];
}

export function ClaimDelegateSteps() {
    const terms = useNetworkTerms();
    const steps = buildSteps(terms);

    return (
        <section
            aria-labelledby="claim-delegate-heading"
            className="relative rounded-lg border border-gray-200 bg-gray-100 p-2 md:rounded-xl dark:border-dark-800 dark:bg-dark-950"
        >
            <picture className={cn(shieldClassName, 'sm:block dark:hidden')}>
                <source
                    media="(min-width: 48rem)"
                    srcSet={claimDelegateShield}
                    width={368.839}
                    height={202.665}
                />
                <img
                    src={claimDelegateShieldSmall}
                    alt=""
                    width={276.629}
                    height={151.999}
                />
            </picture>
            <picture className={cn(shieldClassName, 'dark:sm:block')}>
                <source
                    media="(min-width: 48rem)"
                    srcSet={claimDelegateShieldDark}
                    width={368.839}
                    height={202.665}
                />
                <img
                    src={claimDelegateShieldDark}
                    alt=""
                    width={276.629}
                    height={151.999}
                />
            </picture>

            <div className="relative flex flex-col gap-3 md:gap-4">
                <div className="flex flex-col gap-0.5 px-3.25 md:px-4.25 md-lg:px-3.75">
                    <h2
                        id="claim-delegate-heading"
                        className="text-lg leading-7.5 font-semibold text-gray-900 md:text-2xl md:leading-9 dark:text-dark-50"
                    >
                        Claim your {terms.singular}
                    </h2>
                    <p className="text-xs leading-4 font-medium text-gray-700 sm:max-w-95 md:max-w-105 md:text-sm md:leading-5 md-lg:max-w-139.75 lg:max-w-none dark:text-dark-200">
                        Verify ownership with a one-time signed message, then
                        choose where you want to receive updates.
                    </p>
                </div>

                <ol className="grid divide-y divide-gray-200 overflow-hidden rounded border border-gray-200 bg-white md:rounded-lg md-lg:grid-cols-3 md-lg:divide-x md-lg:divide-y-0 dark:divide-dark-800 dark:border-dark-800 dark:bg-dark-900">
                    {steps.map((step) => (
                        <ClaimDelegateStepItem key={step.number} step={step} />
                    ))}
                </ol>
            </div>
        </section>
    );
}

function ClaimDelegateStepItem({ step }: ClaimDelegateStepItemProperties) {
    return (
        <li className="flex flex-col gap-1 px-3 pt-2 pb-3 md:px-4 md:pt-3 md:pb-4">
            <div className="flex items-center justify-between gap-2 md-lg:flex-col-reverse md-lg:items-start">
                <h3 className="text-sm leading-5 font-semibold text-gray-900 md:text-lg md:leading-7.5 dark:text-dark-50">
                    {step.title}
                </h3>
                <span className="shrink-0 rounded border border-gray-200 bg-gray-100 px-1.5 py-0.5 text-xs leading-4 font-semibold text-gray-700 md:rounded-lg md:px-2 md:py-0.75 dark:border-dark-700 dark:bg-dark-950 dark:text-dark-200">
                    <span className="max-sm:hidden">Step </span>
                    {step.number}
                </span>
            </div>
            <p className="text-xs leading-4 font-medium text-gray-700 md:text-sm md:leading-5 dark:text-dark-200">
                {step.description}
            </p>
        </li>
    );
}
