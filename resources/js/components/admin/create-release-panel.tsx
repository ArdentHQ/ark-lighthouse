import { useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useId } from 'react';
import { toast } from 'sonner';
import RemoveIcon from '@/../images/icons/remove.svg?react';
import StatusWarningIcon from '@/../images/icons/status-warning.svg?react';
import { ReleaseNotesEditor } from '@/components/admin/release-notes-editor';
import { AuthInput } from '@/components/auth/auth-input';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { cn } from '@/lib/utils';
import { store } from '@/routes/admin/releases';
import type { ReleaseType } from '@/types';

type CreateReleasePanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    verifiedDelegateCount: number;
};

type ReleaseFormData = {
    github_url: string;
    version: string;
    title: string;
    type: ReleaseType;
    notes: string;
    notify_delegates: boolean;
};

type ReleaseFieldProperties = {
    label: string;
    htmlFor?: string;
    children: ReactNode;
};

type ReleaseTypeOptionProperties = {
    value: ReleaseType;
    label: string;
    checked: boolean;
    onSelect: (value: ReleaseType) => void;
};

type FieldHintProperties = {
    children: ReactNode;
};

const releaseTypeHints: Record<ReleaseType, string> = {
    regular: 'Standard release with no protocol activation requirement.',
    network_upgrade:
        'Protocol upgrade that delegates must install before the activation height.',
};

function ReleaseField({ label, htmlFor, children }: ReleaseFieldProperties) {
    return (
        <div className="flex flex-col gap-1">
            <label
                htmlFor={htmlFor}
                className="text-sm leading-5 font-medium text-gray-700"
            >
                {label}
            </label>
            {children}
        </div>
    );
}

function ReleaseTypeOption({
    value,
    label,
    checked,
    onSelect,
}: ReleaseTypeOptionProperties) {
    return (
        <label
            className={cn(
                'flex h-9 flex-1 cursor-pointer items-center gap-2 rounded border py-2 pr-3 pl-2 text-sm leading-5 font-semibold transition-default has-focus-visible:ring-3 has-focus-visible:ring-blue-600/50',
                checked
                    ? 'border-blue-200 bg-gray-200 text-gray-900'
                    : 'border-blue-gray-300 bg-white text-blue-gray-700 hover:bg-gray-100',
            )}
        >
            <input
                type="radio"
                name="type"
                value={value}
                checked={checked}
                onChange={() => onSelect(value)}
                className="size-5 shrink-0 cursor-pointer appearance-none rounded-full border-2 border-gray-300 bg-white outline-none checked:border-6 checked:border-blue-600"
            />
            {label}
        </label>
    );
}

function FieldHint({ children }: FieldHintProperties) {
    return (
        <p className="flex items-center gap-1.5 text-xs leading-4 font-medium text-gray-500">
            <StatusWarningIcon
                aria-hidden="true"
                className="shrink-0 rotate-180"
            />
            {children}
        </p>
    );
}

export function CreateReleasePanel({
    open,
    onOpenChange,
    verifiedDelegateCount,
}: CreateReleasePanelProperties) {
    const fieldId = useId();
    const form = useForm<ReleaseFormData>({
        github_url: '',
        version: '',
        title: '',
        type: 'regular',
        notes: '',
        notify_delegates: true,
    });

    const isComplete = [
        form.data.github_url,
        form.data.version,
        form.data.title,
        form.data.notes,
    ].every((value) => value.trim() !== '');

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        form.submit(store(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
                toast.success('Release published');
            },
        });
    }

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                showCloseButton={false}
                overlayClassName="bg-gray-900/10 backdrop-blur-md"
                className="w-full gap-0 border-l-0 bg-white sm:max-w-150"
            >
                <form
                    onSubmit={handleSubmit}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <header className="flex h-12 shrink-0 items-center justify-between border-b border-gray-300 px-6 py-3">
                        <SheetTitle className="text-base leading-6 font-semibold text-gray-900">
                            Create release
                        </SheetTitle>
                        <SheetClose className="flex cursor-pointer items-center rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50">
                            <span className="flex size-4 items-center justify-center">
                                <RemoveIcon />
                            </span>
                            <span className="sr-only">Close</span>
                        </SheetClose>
                    </header>
                    <div className="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto pt-3 pb-6">
                        <SheetDescription className="px-6 text-sm leading-5 text-gray-700">
                            Add release details, choose the release type, and
                            configure notifications.
                        </SheetDescription>
                        <div className="flex flex-col gap-4">
                            <div className="flex flex-col gap-3 px-6">
                                <ReleaseField
                                    label="GitHub release URL"
                                    htmlFor={`${fieldId}-github-url`}
                                >
                                    <AuthInput
                                        id={`${fieldId}-github-url`}
                                        type="url"
                                        value={form.data.github_url}
                                        onChange={(event) =>
                                            form.setData(
                                                'github_url',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="https://github.com/org/repo/releases/tag/x.x.x"
                                        error={form.errors.github_url}
                                    />
                                </ReleaseField>
                                <ReleaseField
                                    label="Version"
                                    htmlFor={`${fieldId}-version`}
                                >
                                    <AuthInput
                                        id={`${fieldId}-version`}
                                        value={form.data.version}
                                        onChange={(event) =>
                                            form.setData(
                                                'version',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Enter version"
                                        error={form.errors.version}
                                    />
                                </ReleaseField>
                                <ReleaseField
                                    label="Title"
                                    htmlFor={`${fieldId}-title`}
                                >
                                    <AuthInput
                                        id={`${fieldId}-title`}
                                        value={form.data.title}
                                        onChange={(event) =>
                                            form.setData(
                                                'title',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Core release v X.Y.Z"
                                        error={form.errors.title}
                                    />
                                </ReleaseField>
                                <fieldset className="flex flex-col gap-1.5">
                                    <div className="flex flex-col gap-1">
                                        <legend className="text-sm leading-5 font-medium text-gray-700">
                                            Release type
                                        </legend>
                                        <div className="flex flex-col gap-2 sm:flex-row">
                                            <ReleaseTypeOption
                                                value="regular"
                                                label="Regular release"
                                                checked={
                                                    form.data.type === 'regular'
                                                }
                                                onSelect={(type) =>
                                                    form.setData('type', type)
                                                }
                                            />
                                            <ReleaseTypeOption
                                                value="network_upgrade"
                                                label="Network upgrade"
                                                checked={
                                                    form.data.type ===
                                                    'network_upgrade'
                                                }
                                                onSelect={(type) =>
                                                    form.setData('type', type)
                                                }
                                            />
                                        </div>
                                    </div>
                                    <FieldHint>
                                        {releaseTypeHints[form.data.type]}
                                    </FieldHint>
                                    <InputError message={form.errors.type} />
                                </fieldset>
                                <div className="flex flex-col gap-1.5">
                                    <ReleaseField
                                        label="Team notes"
                                        htmlFor={`${fieldId}-notes`}
                                    >
                                        <ReleaseNotesEditor
                                            id={`${fieldId}-notes`}
                                            value={form.data.notes}
                                            onChange={(notes) =>
                                                form.setData('notes', notes)
                                            }
                                            placeholder="Write a message to delegates..."
                                            aria-invalid={
                                                form.errors.notes
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                    </ReleaseField>
                                    <FieldHint>
                                        Markdown supported. Shown above the
                                        release notes.
                                    </FieldHint>
                                    <InputError message={form.errors.notes} />
                                </div>
                            </div>
                            <hr className="border-gray-300" />
                            <div className="px-6">
                                <label
                                    htmlFor={`${fieldId}-notify`}
                                    className="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-gray-300 bg-linear-to-l from-white from-35% to-gray-200 to-97% px-4 py-3"
                                >
                                    <span className="flex flex-col gap-0.5">
                                        <span className="text-sm leading-5 font-medium text-gray-900">
                                            Email verified delegates when
                                            published
                                        </span>
                                        <span className="text-xs leading-4 text-gray-700">
                                            {verifiedDelegateCount === 1
                                                ? '1 verified delegate will receive this release.'
                                                : `${verifiedDelegateCount} verified delegates will receive this release.`}
                                        </span>
                                    </span>
                                    <Checkbox
                                        id={`${fieldId}-notify`}
                                        checked={form.data.notify_delegates}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'notify_delegates',
                                                checked === true,
                                            )
                                        }
                                    />
                                </label>
                            </div>
                        </div>
                    </div>
                    <footer className="flex h-17 shrink-0 items-center justify-end gap-2 border-t border-gray-300 px-6 py-4">
                        <SheetClose asChild>
                            <Button type="button" variant="secondary">
                                Cancel
                            </Button>
                        </SheetClose>
                        <Button
                            type="submit"
                            disabled={!isComplete || form.processing}
                        >
                            {form.data.notify_delegates
                                ? 'Publish & send'
                                : 'Publish'}
                        </Button>
                    </footer>
                </form>
            </SheetContent>
        </Sheet>
    );
}
