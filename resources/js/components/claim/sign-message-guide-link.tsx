import { usePage } from '@inertiajs/react';
import { ExternalLink } from '@/components/external-link';
import { cn } from '@/lib/utils';

type SignMessageGuideLinkProperties = {
    className?: string;
};

export function SignMessageGuideLink({
    className,
}: SignMessageGuideLinkProperties) {
    const { arkVault } = usePage().props;

    return (
        <ExternalLink
            href={arkVault.signMessageGuideUrl}
            className={cn(
                'shrink-0 text-xs leading-4 font-medium whitespace-nowrap',
                className,
            )}
        >
            Step-by-step guide
        </ExternalLink>
    );
}
