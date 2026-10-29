import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId } from 'react';
import { AuthInput } from '@/components/auth/auth-input';
import { Notification } from '@/components/notification';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { update } from '@/routes/pending-email';

type ChangeEmailPanelProperties = {
    currentEmail: string;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function ChangeEmailPanel({
    currentEmail,
    open,
    onOpenChange,
}: ChangeEmailPanelProperties) {
    const fieldId = useId();
    const form = useForm({ email: '' });

    const newEmail = form.data.email.trim();
    const canSubmit =
        newEmail !== '' && newEmail !== currentEmail && !form.processing;

    const handleOpenChange = (isOpen: boolean) => {
        if (!isOpen) {
            form.reset();
            form.clearErrors();
        }

        onOpenChange(isOpen);
    };

    const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.submit(update(), {
            preserveScroll: true,
            onSuccess: () => handleOpenChange(false),
        });
    };

    return (
        <SidePanel
            open={open}
            onOpenChange={handleOpenChange}
            title="Change Email"
            description="Update the email address associated with your account."
            onSubmit={handleSubmit}
            footer={
                <>
                    <SheetClose asChild>
                        <Button type="button" variant="secondary">
                            Cancel
                        </Button>
                    </SheetClose>
                    <Button type="submit" disabled={!canSubmit}>
                        Change Email
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-4 px-6">
                <div className="flex flex-col gap-3">
                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor={`${fieldId}-current`}
                            className="text-sm leading-5 font-medium text-gray-700"
                        >
                            Current email
                        </label>
                        <AuthInput
                            id={`${fieldId}-current`}
                            type="email"
                            value={currentEmail}
                            disabled
                            className="disabled:border-gray-400"
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label
                            htmlFor={`${fieldId}-new`}
                            className="text-sm leading-5 font-medium text-gray-700"
                        >
                            New email address
                        </label>
                        <AuthInput
                            id={`${fieldId}-new`}
                            type="email"
                            autoComplete="email"
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            placeholder="Enter a new email address"
                            error={form.errors.email}
                        />
                    </div>
                </div>
                <Notification
                    variant="info"
                    title="Verification required"
                    className="rounded-lg"
                >
                    We'll send a verification link to your new email address.
                    Your current email will remain active until the new one is
                    verified.
                </Notification>
            </div>
        </SidePanel>
    );
}
