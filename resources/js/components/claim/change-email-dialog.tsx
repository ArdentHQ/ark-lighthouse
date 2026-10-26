import { Form } from '@inertiajs/react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useState } from 'react';
import { AuthInput } from '@/components/auth/auth-input';
import { Notification } from '@/components/notification';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogOverlay,
    DialogPortal,
    DialogTitle,
} from '@/components/ui/dialog';
import { email as updateEmail } from '@/routes/delegates/claim';
import type { Delegate } from '@/types';

type ChangeEmailDialogProperties = {
    delegate: Delegate;
    currentEmail: string;
    isOpen: boolean;
    onOpenChange: (isOpen: boolean) => void;
    onUpdated: (email: string) => void;
};

type ChangeEmailFieldProperties = {
    id: string;
    label: string;
    children: React.ReactNode;
};

export function ChangeEmailDialog({
    delegate,
    currentEmail,
    isOpen,
    onOpenChange,
    onUpdated,
}: ChangeEmailDialogProperties) {
    const [newEmail, setNewEmail] = useState('');

    const canSubmit = newEmail !== '' && newEmail !== currentEmail;

    const handleOpenChange = (open: boolean) => {
        if (!open) {
            setNewEmail('');
        }

        onOpenChange(open);
    };

    return (
        <Dialog open={isOpen} onOpenChange={handleOpenChange}>
            <DialogPortal>
                <DialogOverlay className="bg-gray-900/10 backdrop-blur-xs" />
                <DialogPrimitive.Content
                    aria-describedby="change-email-description"
                    className="fixed top-1/2 left-1/2 z-50 flex max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-152 -translate-1/2 flex-col overflow-y-auto rounded-lg bg-white shadow-lg outline-none data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:zoom-out-95 data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
                >
                    <Form
                        {...updateEmail.form(delegate.username)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => {
                            onUpdated(newEmail);
                            handleOpenChange(false);
                        }}
                        className="flex flex-col"
                    >
                        {({ errors, processing, clearErrors }) => (
                            <>
                                <div className="flex items-center justify-between gap-4 border-b border-gray-300 px-6 py-3.5">
                                    <DialogTitle className="text-base leading-6 font-semibold text-gray-900">
                                        Change email address
                                    </DialogTitle>
                                    <DialogPrimitive.Close
                                        aria-label="Close"
                                        className="flex cursor-pointer rounded p-1 text-gray-700 outline-none transition-default hover:bg-gray-300 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50"
                                    >
                                        <X
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                    </DialogPrimitive.Close>
                                </div>

                                <div className="flex flex-col gap-4 px-6 pt-4 pb-8">
                                    <p
                                        id="change-email-description"
                                        className="text-sm leading-5 text-gray-700"
                                    >
                                        Enter the email address you want to use
                                        for this account.
                                    </p>

                                    <div className="flex flex-col gap-3">
                                        <ChangeEmailField
                                            id="current_email"
                                            label="Current email"
                                        >
                                            <AuthInput
                                                id="current_email"
                                                type="email"
                                                value={currentEmail}
                                                disabled
                                                readOnly
                                            />
                                        </ChangeEmailField>

                                        <ChangeEmailField
                                            id="email"
                                            label="New email address"
                                        >
                                            <AuthInput
                                                id="email"
                                                name="email"
                                                type="email"
                                                required
                                                autoComplete="email"
                                                placeholder="you@example.com"
                                                value={newEmail}
                                                disabled={processing}
                                                onChange={(event) => {
                                                    setNewEmail(
                                                        event.target.value,
                                                    );
                                                    clearErrors('email');
                                                }}
                                                error={errors.email}
                                            />
                                        </ChangeEmailField>

                                        <Notification
                                            variant="info"
                                            title="A new verification email will be sent to this address."
                                        >
                                            Your current verification link will
                                            no longer work.
                                        </Notification>
                                    </div>
                                </div>

                                <div className="flex justify-end gap-2 border-t border-gray-300 px-6 py-4">
                                    <DialogPrimitive.Close asChild>
                                        <Button
                                            type="button"
                                            className="bg-blue-100 text-blue-600 hover:bg-blue-100"
                                        >
                                            Cancel
                                        </Button>
                                    </DialogPrimitive.Close>
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        disabled={!canSubmit || processing}
                                    >
                                        Update email
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </DialogPrimitive.Content>
            </DialogPortal>
        </Dialog>
    );
}

function ChangeEmailField({ id, label, children }: ChangeEmailFieldProperties) {
    return (
        <div className="flex flex-col gap-1">
            <label
                htmlFor={id}
                className="text-sm leading-5 font-medium text-gray-700"
            >
                {label}
            </label>
            {children}
        </div>
    );
}
