import { useForm } from '@inertiajs/react';
import type { SubmitEvent } from 'react';
import { useId } from 'react';
import DoubleCheckIcon from '@/../images/icons/double-check.svg?react';
import { AuthPasswordInput } from '@/components/auth/auth-password-input';
import { meetsPasswordRequirements } from '@/components/auth/password-requirements';
import { PasswordWithRequirements } from '@/components/auth/password-with-requirements';
import { SidePanel } from '@/components/side-panel';
import { Button } from '@/components/ui/button';
import { SheetClose } from '@/components/ui/sheet';
import { update } from '@/routes/user-password';

type ChangePasswordPanelProperties = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function ChangePasswordPanel({
    open,
    onOpenChange,
}: ChangePasswordPanelProperties) {
    const fieldId = useId();
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const { current_password, password, password_confirmation } = form.data;
    const isConfirmed =
        password_confirmation !== '' && password_confirmation === password;
    const isMismatched = password_confirmation !== '' && !isConfirmed;
    const canSubmit =
        current_password !== '' &&
        meetsPasswordRequirements(password) &&
        isConfirmed &&
        !form.processing;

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
            title="Change Password"
            description="Choose a new password for your account."
            onSubmit={handleSubmit}
            footer={
                <>
                    <SheetClose asChild>
                        <Button type="button" variant="secondary">
                            Cancel
                        </Button>
                    </SheetClose>
                    <Button type="submit" disabled={!canSubmit}>
                        Change Password
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3 px-6">
                <div className="flex flex-col gap-1">
                    <label
                        htmlFor={`${fieldId}-current`}
                        className="text-sm leading-5 font-medium text-gray-700"
                    >
                        Current Password
                    </label>
                    <AuthPasswordInput
                        id={`${fieldId}-current`}
                        autoComplete="current-password"
                        value={current_password}
                        onChange={(event) => {
                            form.setData(
                                'current_password',
                                event.target.value,
                            );
                            form.clearErrors('current_password');
                        }}
                        placeholder="Enter your current password"
                        error={form.errors.current_password}
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label
                        htmlFor={`${fieldId}-new`}
                        className="text-sm leading-5 font-medium text-gray-700"
                    >
                        New password
                    </label>
                    <PasswordWithRequirements
                        id={`${fieldId}-new`}
                        autoComplete="new-password"
                        value={password}
                        onChange={(event) => {
                            form.setData('password', event.target.value);
                            form.clearErrors('password');
                        }}
                        placeholder="Enter a new password"
                        error={form.errors.password}
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label
                        htmlFor={`${fieldId}-confirmation`}
                        className="text-sm leading-5 font-medium text-gray-700"
                    >
                        Confirm new password
                    </label>
                    <AuthPasswordInput
                        id={`${fieldId}-confirmation`}
                        autoComplete="new-password"
                        value={password_confirmation}
                        onChange={(event) =>
                            form.setData(
                                'password_confirmation',
                                event.target.value,
                            )
                        }
                        placeholder="Re-enter your new password"
                        error={
                            isMismatched ? 'Passwords do not match.' : undefined
                        }
                        status={
                            isConfirmed ? (
                                <DoubleCheckIcon
                                    role="img"
                                    aria-label="Passwords match"
                                    className="size-4 text-green-700"
                                />
                            ) : undefined
                        }
                    />
                </div>
            </div>
        </SidePanel>
    );
}
