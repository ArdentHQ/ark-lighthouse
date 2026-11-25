import { useHttp } from '@inertiajs/react';
import { useId, useRef, useState } from 'react';
import type { ChangeEvent, ReactNode } from 'react';
import { toast } from 'sonner';
import { ReleasePreviewDialog } from '@/components/admin/release-preview-dialog';
import type { PreviewedRelease } from '@/components/admin/release-preview-dialog';
import { Divider } from '@/components/divider';
import { Notification } from '@/components/notification';
import { showNotificationToast } from '@/components/notification-toast';
import { SearchInput } from '@/components/search-input';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { SheetClose } from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import { cn, formatNumber, formatRank } from '@/lib/utils';
import { delegateView } from '@/routes/admin/releases';
import { store as sendReminders } from '@/routes/admin/releases/reminders';
import type { AdminRelease } from '@/types';

export type ReminderRecipient = {
    address: string;
    username: string | null;
    rank: number | null;
};

export type ReleaseReminders = {
    pendingCount: number;
    recipients: ReminderRecipient[];
};

type ReleaseRemindersPanelProperties = {
    release: AdminRelease;
    reminders: ReleaseReminders;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type SentReminders = {
    delegateCount: number;
};

type CurrentReleaseSummaryProperties = {
    release: AdminRelease;
    pendingCount: number;
    reachableCount: number;
};

type SummaryRowProperties = {
    label: string;
    children: ReactNode;
};

type RecipientRowProperties = {
    recipient: ReminderRecipient;
    checked: boolean;
    disabled: boolean;
    onCheckedChange: (address: string, checked: boolean) => void;
};

const sendFailureMessage =
    'Something went wrong while sending the reminders. Please try again.';

const previewFailureMessage =
    'The preview could not be loaded. Please try again.';

function SectionHeading({ children }: { children: ReactNode }) {
    return (
        <h3 className="text-base leading-6 font-semibold text-gray-700 dark:text-dark-200">
            {children}
        </h3>
    );
}

function SummaryRow({ label, children }: SummaryRowProperties) {
    return (
        <div className="flex flex-col gap-0.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
            <dt className="text-xs leading-4 text-gray-700 sm:text-sm sm:leading-5 dark:text-dark-200">
                {label}
            </dt>
            <dd className="text-sm leading-5 font-semibold text-gray-900 dark:text-dark-50">
                {children}
            </dd>
        </div>
    );
}

function CurrentReleaseSummary({
    release,
    pendingCount,
    reachableCount,
}: CurrentReleaseSummaryProperties) {
    const terms = useNetworkTerms();
    const countLabel = (count: number): string =>
        `${formatNumber(count)} ${count === 1 ? terms.singular : terms.plural}`;

    return (
        <div className="overflow-hidden rounded-xl border border-gray-300 dark:border-dark-700">
            <div className="flex flex-col gap-2 p-1 pb-3">
                <p className="flex min-w-0 items-center gap-3 rounded-lg border border-gray-100 bg-gray-50 px-3 py-1 text-xs leading-4 font-semibold text-gray-900 sm:text-sm sm:leading-5 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-50">
                    <span className="shrink-0">{release.version}</span>
                    <Divider className="h-4" />
                    <span className="truncate">
                        {release.title ?? 'Untitled release'}
                    </span>
                </p>
                <dl className="flex flex-col gap-2 px-3">
                    <SummaryRow label="Pending confirmation">
                        {countLabel(pendingCount)}
                    </SummaryRow>
                    <SummaryRow label="Reachable">
                        {countLabel(reachableCount)}
                    </SummaryRow>
                </dl>
            </div>
            <p className="bg-gray-100 px-4 py-3 text-xs leading-4 font-medium text-gray-700 sm:text-sm sm:leading-5 dark:bg-dark-800 dark:text-dark-200">
                Recipients must have a verified email address.
            </p>
        </div>
    );
}

function RecipientRow({
    recipient,
    checked,
    disabled,
    onCheckedChange,
}: RecipientRowProperties) {
    return (
        <li>
            <label
                className={cn(
                    'flex items-center gap-2 rounded-lg border px-2 py-2 text-sm leading-5 font-semibold transition-default',
                    disabled
                        ? 'cursor-not-allowed border-gray-200 bg-gray-50 text-gray-500 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-500'
                        : checked
                          ? 'cursor-pointer border-blue-200 bg-blue-50 text-blue-600 dark:border-dark-600 dark:bg-dark-950 dark:text-dark-50'
                          : 'cursor-pointer border-gray-300 bg-white text-gray-900 hover:bg-gray-50 dark:border-dark-700 dark:bg-dark-900 dark:text-dark-200 dark:hover:bg-dark-800',
                )}
            >
                <Checkbox
                    checked={checked}
                    disabled={disabled}
                    onCheckedChange={(state) =>
                        onCheckedChange(recipient.address, state === true)
                    }
                />
                <span className="min-w-0 flex-1 truncate">
                    {recipient.username ?? recipient.address}
                </span>
                {recipient.rank !== null && (
                    <span
                        className={cn(
                            'shrink-0 font-medium',
                            disabled
                                ? 'text-gray-500 dark:text-dark-500'
                                : 'text-gray-700 dark:text-dark-200',
                        )}
                    >
                        #{formatRank(recipient.rank)}
                    </span>
                )}
            </label>
        </li>
    );
}

function matchesSearch(recipient: ReminderRecipient, term: string): boolean {
    const needle = term.trim().toLowerCase();

    return (
        needle === '' ||
        (recipient.username?.toLowerCase().includes(needle) ?? false) ||
        recipient.address.toLowerCase().includes(needle)
    );
}

export function ReleaseRemindersPanel({
    release,
    reminders,
    open,
    onOpenChange,
}: ReleaseRemindersPanelProperties) {
    const terms = useNetworkTerms();
    const fieldId = useId();
    const searchReference = useRef<HTMLInputElement>(null);
    const [search, setSearch] = useState('');
    const [selected, setSelected] = useState<ReadonlySet<string>>(new Set());
    const [sendError, setSendError] = useState<string>();
    const sendRequest = useHttp<{ delegates: string[] }, SentReminders>({
        delegates: [],
    });
    const previewRequest = useHttp<Record<string, never>, PreviewedRelease>();
    const [previewedRelease, setPreviewedRelease] =
        useState<PreviewedRelease>();
    const [isPreviewOpen, setIsPreviewOpen] = useState(false);

    const { recipients } = reminders;
    const visibleRecipients = recipients.filter((recipient) =>
        matchesSearch(recipient, search),
    );
    const isSending = sendRequest.processing;
    const areAllVisibleSelected =
        visibleRecipients.length > 0 &&
        visibleRecipients.every((recipient) => selected.has(recipient.address));
    const isSomeVisibleSelected = visibleRecipients.some((recipient) =>
        selected.has(recipient.address),
    );

    function handleSearchChange(event: ChangeEvent<HTMLInputElement>): void {
        setSearch(event.target.value);
    }

    function handleSearchClear(): void {
        setSearch('');
        searchReference.current?.focus();
    }

    function handleRecipientChange(address: string, checked: boolean): void {
        setSelected((current) => {
            const next = new Set(current);

            if (checked) {
                next.add(address);
            } else {
                next.delete(address);
            }

            return next;
        });
    }

    function handleSelectAllChange(checked: boolean): void {
        setSelected((current) => {
            const next = new Set(current);

            for (const recipient of visibleRecipients) {
                if (checked) {
                    next.add(recipient.address);
                } else {
                    next.delete(recipient.address);
                }
            }

            return next;
        });
    }

    function handlePreview(): void {
        if (previewRequest.processing) {
            return;
        }

        previewRequest
            .submit(delegateView(release.id))
            .then((result: PreviewedRelease | undefined) => {
                if (result === undefined) {
                    toast.error(previewFailureMessage);

                    return;
                }

                setPreviewedRelease(result);
                setIsPreviewOpen(true);
            })
            .catch(() => toast.error(previewFailureMessage));
    }

    function handleSend(): void {
        let failureMessage = sendFailureMessage;

        setSendError(undefined);
        sendRequest.transform(() => ({ delegates: [...selected] }));
        sendRequest
            .submit(sendReminders(release.id), {
                onError: (errors) => {
                    failureMessage =
                        Object.values(errors)[0] ?? sendFailureMessage;
                },
            })
            .then((result: SentReminders | undefined) => {
                if (result === undefined) {
                    setSendError(failureMessage);

                    return;
                }

                onOpenChange(false);
                showNotificationToast({
                    title: 'Update reminders sent',
                    message: `Reminder emails have been sent to ${formatNumber(result.delegateCount)} ${result.delegateCount === 1 ? terms.singular : terms.plural}.`,
                    variant: 'success',
                });
            })
            .catch(() => setSendError(failureMessage));
    }

    return (
        <>
            <SidePanel
                open={open}
                onOpenChange={onOpenChange}
                title="Send update reminders"
                description={`Select ${terms.plural} who haven't confirmed the update and send them an email reminder.`}
                footerClassName="grid h-auto grid-cols-2 sm:flex sm:h-17"
                footer={
                    <>
                        <Button
                            type="button"
                            variant="secondary"
                            disabled={previewRequest.processing}
                            onClick={handlePreview}
                            className="max-sm:order-2 sm:mr-auto"
                        >
                            Preview
                        </Button>
                        <div className="contents sm:flex sm:gap-2">
                            <SheetClose asChild>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    className="max-sm:order-1"
                                >
                                    Cancel
                                </Button>
                            </SheetClose>
                            <Button
                                type="button"
                                disabled={selected.size === 0 || isSending}
                                onClick={handleSend}
                                aria-label={
                                    isSending ? 'Sending reminders' : undefined
                                }
                                className="max-sm:order-3 max-sm:col-span-2 sm:min-w-17.5"
                            >
                                {isSending ? (
                                    <Spinner className="size-4" />
                                ) : (
                                    `Send reminders (${formatNumber(selected.size)})`
                                )}
                            </Button>
                        </div>
                    </>
                }
                bodyClassName="pb-0"
            >
                <div className="flex flex-col gap-1 px-6">
                    <SectionHeading>Current release</SectionHeading>
                    <CurrentReleaseSummary
                        release={release}
                        pendingCount={reminders.pendingCount}
                        reachableCount={recipients.length}
                    />
                </div>
                <div className="flex flex-col gap-1 px-6 pb-6">
                    <SectionHeading>Recipients</SectionHeading>
                    <div className="overflow-hidden rounded-xl border border-gray-300 dark:border-dark-700">
                        <div className="border-b border-gray-300 p-4 dark:border-dark-700">
                            <SearchInput
                                id={`${fieldId}-search`}
                                label={`Search ${terms.plural} by name or address`}
                                placeholder={`Search by ${terms.singular} name or address...`}
                                compactPlaceholder="Search ..."
                                searchState={{
                                    value: search,
                                    inputReference: searchReference,
                                    handleChange: handleSearchChange,
                                    handleSubmit: (event) =>
                                        event.preventDefault(),
                                    handleClear: handleSearchClear,
                                }}
                                className="h-11 border-gray-300 dark:border-dark-500"
                            />
                        </div>
                        <div className="flex flex-col gap-1 p-2">
                            <div className="flex items-center justify-between gap-4 px-2 py-1">
                                <label className="flex cursor-pointer items-center gap-2 text-sm leading-5 font-semibold text-gray-700 has-disabled:cursor-not-allowed dark:text-dark-200">
                                    <Checkbox
                                        checked={
                                            areAllVisibleSelected
                                                ? true
                                                : isSomeVisibleSelected
                                                  ? 'indeterminate'
                                                  : false
                                        }
                                        disabled={
                                            isSending ||
                                            visibleRecipients.length === 0
                                        }
                                        onCheckedChange={(state) =>
                                            handleSelectAllChange(
                                                state === true,
                                            )
                                        }
                                    />
                                    Select All
                                </label>
                                <p
                                    aria-live="polite"
                                    className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200"
                                >
                                    {formatNumber(selected.size)} of{' '}
                                    {formatNumber(recipients.length)} selected
                                </p>
                            </div>
                            {visibleRecipients.length === 0 ? (
                                <p className="px-2 py-4 text-center text-sm leading-5 text-gray-700 dark:text-dark-200">
                                    {recipients.length === 0
                                        ? `No unconfirmed ${terms.plural} can be reached by email.`
                                        : `No ${terms.plural} match your search.`}
                                </p>
                            ) : (
                                <ul className="flex flex-col gap-1">
                                    {visibleRecipients.map((recipient) => (
                                        <RecipientRow
                                            key={recipient.address}
                                            recipient={recipient}
                                            checked={selected.has(
                                                recipient.address,
                                            )}
                                            disabled={isSending}
                                            onCheckedChange={
                                                handleRecipientChange
                                            }
                                        />
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>
                </div>
                {sendError !== undefined && (
                    <div className="sticky bottom-0 mt-auto flex justify-end px-6 pb-4">
                        <Notification
                            variant="error"
                            title="Failed to send reminders"
                            onDismiss={() => setSendError(undefined)}
                            className="w-full overflow-hidden rounded-xl shadow-lg sm:max-w-md"
                        >
                            {sendError}
                        </Notification>
                    </div>
                )}
            </SidePanel>
            {previewedRelease !== undefined && (
                <ReleasePreviewDialog
                    open={isPreviewOpen}
                    onOpenChange={setIsPreviewOpen}
                    release={previewedRelease.release}
                    preview={previewedRelease.preview}
                />
            )}
        </>
    );
}
