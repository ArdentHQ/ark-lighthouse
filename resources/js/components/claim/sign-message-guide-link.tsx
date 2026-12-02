import { ExternalLink } from '@/components/external-link';
import { cn } from '@/lib/utils';

type SignMessageGuideLinkProperties = {
    className?: string;
};

const ARK_VAULT_SIGN_MESSAGE_GUIDE_URL =
    'https://arkvault.io/docs/transactions/features/messages#content-sign-a-message';

export function SignMessageGuideLink({
    className,
}: SignMessageGuideLinkProperties) {
    return (
        <ExternalLink
            href={ARK_VAULT_SIGN_MESSAGE_GUIDE_URL}
            className={cn('text-xs leading-4', className)}
        >
            Step by step guide
        </ExternalLink>
    );
}
