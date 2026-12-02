import { usePage } from '@inertiajs/react';
import { ExternalLink } from '@/components/external-link';
import { cn } from '@/lib/utils';

type SignMessageGuideLinkProperties = {
    className?: string;
};

export function SignMessageGuideLink({
    className,
}: SignMessageGuideLinkProperties) {
    const { signMessageGuideUrl } = usePage().props;

    return (
        <ExternalLink
            href={signMessageGuideUrl}
            className={cn('text-xs leading-4', className)}
        >
            Step by step guide
        </ExternalLink>
    );
}
