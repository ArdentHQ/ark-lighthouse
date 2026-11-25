import { useHttp } from '@inertiajs/react';
import { toast } from 'sonner';
import { CopyButton } from '@/components/copy-button';
import { DelegateCardField } from '@/components/delegates/delegate-card-field';
import { DelegateClaimBadge } from '@/components/delegates/delegate-claim-badge';
import { DelegateConfirmationBadge } from '@/components/delegates/delegate-confirmation-badge';
import {
    DelegateName,
    delegateName,
} from '@/components/delegates/delegate-name';
import { DelegateStatusBadge } from '@/components/delegates/delegate-status-badge';
import { showNotificationToast } from '@/components/notification-toast';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { formatCalendarDate } from '@/lib/dates';
import { capitalise, cn, formatRank, truncateMiddle } from '@/lib/utils';
import { releaseEmail } from '@/routes/admin/delegates';
import type { AdminDelegate } from '@/types';

type AdminDelegateDetailsProperties = {
    delegate: AdminDelegate | null;
    targetVersion: string | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type ResendEmailResult = {
    type: 'success' | 'error';
    title: string;
    message: string;
};

type AdminDelegateDetailsSectionProperties = {
    title: string;
    children: React.ReactNode;
};

type AdminDelegateDetailsFieldProperties = {
    label: string;
    children: React.ReactNode;
};

type AdminDelegateDetailsReleaseProperties = {
    isConfirmed: boolean;
    observedVersion: string | null;
    targetVersion: string;
};

type AdminDelegateDetailsLastConfirmedProperties = {
    version: string | null;
    confirmedAt: string | null;
};

const copyButtonClassName =
    'text-gray-700 hover:text-blue-600 dark:text-dark-200 dark:hover:text-dark-blue-400';

export function AdminDelegateDetails({
    delegate,
    targetVersion,
    open,
    onOpenChange,
}: AdminDelegateDetailsProperties) {
    const terms = useNetworkTerms();

    return (
        <SidePanel
            open={open}
            onOpenChange={onOpenChange}
            title={`${capitalise(terms.singular)} details`}
            className="sm:max-w-none md:w-150"
            bodyClassName="px-6 pt-4"
            footer={
                <ResendButton
                    key={delegate?.address}
                    delegate={delegate}
                    targetVersion={targetVersion}
                />
            }
        >
            {delegate !== null && (
                <>
                    <AdminDelegateDetailsIdentity delegate={delegate} />

                    {targetVersion !== null && (
                        <AdminDelegateDetailsSection title="Current release">
                            <AdminDelegateDetailsRelease
                                isConfirmed={delegate.is_confirmed}
                                observedVersion={delegate.observed_version}
                                targetVersion={targetVersion}
                            />
                        </AdminDelegateDetailsSection>
                    )}

                    <AdminDelegateDetailsSection title="Activity">
                        <AdminDelegateDetailsCard>
                            <AdminDelegateDetailsField label="Last seen">
                                {delegate.last_seen === null ? (
                                    <NotAvailable />
                                ) : (
                                    `Logged in ${delegate.last_seen}`
                                )}
                            </AdminDelegateDetailsField>
                            <AdminDelegateDetailsField label="Last confirmed release">
                                <AdminDelegateDetailsLastConfirmed
                                    version={delegate.confirmed_version}
                                    confirmedAt={delegate.confirmed_at}
                                />
                            </AdminDelegateDetailsField>
                            <AdminDelegateDetailsField
                                label={`${capitalise(terms.singular)} address`}
                            >
                                <span title={delegate.address}>
                                    {truncateMiddle(delegate.address, 5)}
                                </span>
                                <CopyButton
                                    value={delegate.address}
                                    successMessage="Address copied"
                                    aria-label={`Copy address of ${delegateName(delegate)}`}
                                    className={copyButtonClassName}
                                />
                            </AdminDelegateDetailsField>
                            <AdminDelegateDetailsField label="Claimed">
                                {delegate.is_claimed ? 'Yes' : <NotAvailable />}
                            </AdminDelegateDetailsField>
                        </AdminDelegateDetailsCard>
                    </AdminDelegateDetailsSection>

                    <AdminDelegateDetailsSection title="Contact">
                        <AdminDelegateDetailsCard>
                            <AdminDelegateDetailsField label="Email">
                                {delegate.email === null ? (
                                    <NotAvailable />
                                ) : (
                                    <>
                                        <span className="truncate">
                                            {delegate.email}
                                        </span>
                                        <CopyButton
                                            value={delegate.email}
                                            successMessage="Email copied"
                                            aria-label={`Copy email of ${delegateName(delegate)}`}
                                            className={copyButtonClassName}
                                        />
                                    </>
                                )}
                            </AdminDelegateDetailsField>
                            <AdminDelegateDetailsField label="Last contacted">
                                {delegate.last_contacted ?? <NotAvailable />}
                            </AdminDelegateDetailsField>
                            <AdminDelegateDetailsField label="Emails sent">
                                {delegate.emails_sent}
                            </AdminDelegateDetailsField>
                        </AdminDelegateDetailsCard>
                    </AdminDelegateDetailsSection>
                </>
            )}
        </SidePanel>
    );
}

/**
 * Keyed by delegate so each one has its own request: switching delegates
 * while a resend is in flight starts the next one with a fresh button.
 */
function ResendButton({
    delegate,
    targetVersion,
}: {
    delegate: AdminDelegate | null;
    targetVersion: string | null;
}) {
    const resendRequest = useHttp<Record<string, never>, ResendEmailResult>();
    const terms = useNetworkTerms();

    const canResend =
        delegate !== null &&
        delegate.is_claimed &&
        !delegate.is_confirmed &&
        delegate.status !== 'resigned' &&
        targetVersion !== null;

    const handleResend = () => {
        if (delegate === null) {
            return;
        }

        resendRequest
            .submit(releaseEmail(delegate.address))
            .then((result: ResendEmailResult | undefined) => {
                if (result === undefined) {
                    toast.error(
                        `Something went wrong while emailing this ${terms.singular}.`,
                    );

                    return;
                }

                showNotificationToast({
                    title: result.title,
                    message: result.message,
                    variant: result.type,
                });
            })
            .catch(() =>
                toast.error(
                    `Something went wrong while emailing this ${terms.singular}.`,
                ),
            );
    };

    return (
        <Button
            type="button"
            variant="primary"
            disabled={!canResend || resendRequest.processing}
            className="max-sm:w-full"
            onClick={handleResend}
        >
            Resend email
        </Button>
    );
}

function AdminDelegateDetailsIdentity({
    delegate,
}: {
    delegate: AdminDelegate;
}) {
    return (
        <div className="flex flex-col gap-2 rounded-lg border border-blue-200 bg-linear-to-r from-blue-100 to-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl dark:border-dark-blue-700 dark:from-dark-blue-700 dark:to-dark-900">
            <p className="flex min-w-0 items-center gap-2 text-sm leading-5 font-semibold text-blue-900 sm:gap-3 sm:text-base sm:leading-6 dark:text-dark-blue-50">
                <span className="shrink-0">
                    {delegate.rank === null
                        ? 'Unranked'
                        : `Rank #${formatRank(delegate.rank)}`}
                </span>
                <span
                    aria-hidden="true"
                    className="h-3 w-px shrink-0 bg-blue-200 sm:h-4 dark:bg-dark-blue-600"
                />
                <DelegateName delegate={delegate} className="truncate" />
            </p>
            <span
                aria-hidden="true"
                className="border-t border-dashed border-blue-300 sm:hidden dark:border-dark-blue-600"
            />
            <span className="flex shrink-0 flex-wrap gap-2">
                <DelegateStatusBadge status={delegate.status} />
                <DelegateClaimBadge isClaimed={delegate.is_claimed} />
            </span>
        </div>
    );
}

function AdminDelegateDetailsRelease({
    isConfirmed,
    observedVersion,
    targetVersion,
}: AdminDelegateDetailsReleaseProperties) {
    const terms = useNetworkTerms();

    return (
        <div>
            <div
                className={cn(
                    'flex flex-col gap-2 rounded-t-lg border-x border-t bg-white px-2 pt-2 pb-4 sm:rounded-t-xl dark:bg-transparent',
                    isConfirmed
                        ? 'border-green-200 dark:border-green-500'
                        : 'border-yellow-200 dark:border-yellow-300',
                )}
            >
                <p className="rounded border border-gray-200 bg-linear-to-l from-white from-35% to-gray-200 px-3 py-1 text-xs leading-4 font-semibold text-gray-900 sm:rounded-lg sm:text-sm sm:leading-5 dark:border-dark-800 dark:from-dark-900 dark:to-dark-800 dark:text-dark-50">
                    {targetVersion}
                </p>
                <dl className="flex flex-col gap-2 px-2 sm:px-4">
                    <AdminDelegateDetailsField label="Confirmation">
                        <DelegateConfirmationBadge
                            isConfirmed={isConfirmed}
                            className={cn(
                                'w-auto',
                                !isConfirmed &&
                                    'text-gray-700 dark:text-dark-200',
                            )}
                        />
                    </AdminDelegateDetailsField>
                    <AdminDelegateDetailsField label="Running version">
                        {observedVersion ?? <NotAvailable />}
                    </AdminDelegateDetailsField>
                    <AdminDelegateDetailsField label="Target version">
                        {targetVersion}
                    </AdminDelegateDetailsField>
                </dl>
            </div>
            <div
                className={cn(
                    'flex flex-col gap-0.5 rounded-b-lg border-x border-b px-4 pt-2 pb-3 sm:rounded-b-xl sm:px-6',
                    isConfirmed
                        ? 'border-green-200 bg-green-100 dark:border-green-500 dark:bg-green-900'
                        : 'border-yellow-200 bg-yellow-50 dark:border-yellow-300 dark:bg-dark-800',
                )}
            >
                <p
                    className={cn(
                        'text-sm leading-5 font-semibold',
                        isConfirmed
                            ? 'text-green-700 dark:text-green-500'
                            : 'text-yellow-900 dark:text-yellow-800',
                    )}
                >
                    {isConfirmed ? 'Confirmed' : 'Needs attention'}
                </p>
                <p className="text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
                    {isConfirmed
                        ? `This ${terms.singular} is confirmed and running the required version.`
                        : `This ${terms.singular} hasn't confirmed ${terms.software} ${targetVersion}.`}
                </p>
            </div>
        </div>
    );
}

function AdminDelegateDetailsSection({
    title,
    children,
}: AdminDelegateDetailsSectionProperties) {
    return (
        <section className="flex flex-col gap-1">
            <h3 className="text-sm leading-5 font-semibold text-gray-700 sm:text-base sm:leading-6 dark:text-dark-200">
                {title}
            </h3>
            {children}
        </section>
    );
}

function AdminDelegateDetailsCard({ children }: { children: React.ReactNode }) {
    return (
        <dl className="flex flex-col gap-2 rounded-lg border border-gray-300 bg-white px-4 py-3 sm:rounded-xl sm:px-6 sm:py-4 dark:border-dark-700 dark:bg-transparent">
            {children}
        </dl>
    );
}

function AdminDelegateDetailsField({
    label,
    children,
}: AdminDelegateDetailsFieldProperties) {
    return (
        <DelegateCardField
            label={label}
            className="gap-0.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
            labelClassName="font-medium whitespace-nowrap sm:text-sm sm:leading-5 sm:font-normal"
            valueClassName="min-w-0 items-center text-sm leading-5 font-semibold whitespace-nowrap text-gray-900 dark:text-dark-50"
        >
            {children}
        </DelegateCardField>
    );
}

function AdminDelegateDetailsLastConfirmed({
    version,
    confirmedAt,
}: AdminDelegateDetailsLastConfirmedProperties) {
    const terms = useNetworkTerms();

    if (version === null) {
        return <NotAvailable />;
    }

    return (
        <span className="flex items-center gap-2">
            {`${terms.software} ${version}`}
            {confirmedAt !== null && (
                <>
                    <span
                        aria-hidden="true"
                        className="h-3 w-px shrink-0 bg-gray-300 dark:bg-dark-700"
                    />
                    <time dateTime={confirmedAt}>
                        {formatCalendarDate(confirmedAt)}
                    </time>
                </>
            )}
        </span>
    );
}

function NotAvailable() {
    return <span className="text-gray-500 dark:text-dark-500">N/A</span>;
}
