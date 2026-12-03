import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { cn } from '@/lib/utils';

type SignMessageStepsProperties = {
    className?: string;
};

type SignMessageStepProperties = {
    number: number;
    children: ReactNode;
};

export function SignMessageSteps({ className }: SignMessageStepsProperties) {
    const terms = useNetworkTerms();
    const { arkVault } = usePage().props;

    return (
        <ol
            className={cn(
                'flex flex-col gap-1 text-gray-700 dark:text-dark-200',
                className,
            )}
        >
            <SignMessageStep number={1}>
                In{' '}
                <a
                    href={arkVault.url}
                    target="_blank"
                    rel="noreferrer"
                    className="rounded font-medium text-blue-600 outline-none hover:text-blue-700 hover:underline focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-blue-400 dark:hover:text-dark-blue-300"
                >
                    ARK Vault
                    <span className="sr-only"> (opens in a new tab)</span>
                </a>
                , open the address that registered this {terms.singular}.
            </SignMessageStep>
            <SignMessageStep number={2}>
                Click <span className="font-bold">⋮</span> (top right)
                {' → '}
                <span className="font-medium">Sign Message</span>, paste the
                message above and click{' '}
                <span className="font-medium">Sign</span>.
            </SignMessageStep>
            <SignMessageStep number={3}>
                Click <span className="font-medium">Copy Signature</span> and
                paste it below.
            </SignMessageStep>
        </ol>
    );
}

function SignMessageStep({ number, children }: SignMessageStepProperties) {
    return (
        <li className="flex gap-1.5">
            <span className="w-3.5 shrink-0">{number}.</span>
            <span>{children}</span>
        </li>
    );
}
