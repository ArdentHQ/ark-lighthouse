import { router, setLayoutProps, usePage } from '@inertiajs/react';
import { useState } from 'react';

import DeleteIcon from '@/../images/icons/delete.svg?react';
import EmailActionEditIcon from '@/../images/icons/email-action-edit.svg?react';
import ProtectionShieldIcon from '@/../images/icons/protection-shield.svg?react';
import ShieldWarningIcon from '@/../images/icons/shield-warning.svg?react';
import { PageHead } from '@/components/page-head';
import { ChangeEmailPanel } from '@/components/settings/change-email-panel';
import { ChangePasswordPanel } from '@/components/settings/change-password-panel';
import { DeleteAccountModal } from '@/components/settings/delete-account-modal';
import { NotificationPreferencesPanel } from '@/components/settings/notification-preferences-panel';
import { NotificationSettingsSummary } from '@/components/settings/notification-settings-summary';
import { RecoveryCodesPanel } from '@/components/settings/recovery-codes-panel';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsRow } from '@/components/settings/settings-row';
import { TwoFactorCodeModal } from '@/components/settings/two-factor-code-modal';
import { TwoFactorSetupPanel } from '@/components/settings/two-factor-setup-panel';
import { Button } from '@/components/ui/button';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type { ChatWebhooks, NotificationPreferences } from '@/types';
import {
    confirmAccess,
    disableConfirmed,
    enable as enableTwoFactor,
} from '@/routes/two-factor';

type SettingsProperties = {
    notificationsAvailable: boolean;
    notificationPreferences: NotificationPreferences;
    notifyByEmail: boolean;
    twoFactorEnabled: boolean;
    chatWebhooks: ChatWebhooks;
    isTwoFactorConfirmed: boolean;
};

type ProtectedAction =
    | 'change-email'
    | 'change-password'
    | 'view-recovery-codes'
    | 'delete-account';

export default function Settings({
    notificationsAvailable,
    notificationPreferences,
    notifyByEmail,
    twoFactorEnabled,
    chatWebhooks,
    isTwoFactorConfirmed,
}: SettingsProperties) {
    const terms = useNetworkTerms();
    const { auth } = usePage().props;
    const isEmailVerified = auth.user.email_verified_at !== null;
    const [isManagingNotifications, setIsManagingNotifications] =
        useState(false);
    const [protectedAction, setProtectedAction] =
        useState<ProtectedAction | null>(null);
    const [isSettingUpTwoFactor, setIsSettingUpTwoFactor] = useState(false);
    const [isDisablingTwoFactor, setIsDisablingTwoFactor] = useState(false);
    const [isEnablingTwoFactor, setIsEnablingTwoFactor] = useState(false);

    setLayoutProps({ topSpacing: 'medium' });

    const isTwoFactorCodeRequired = twoFactorEnabled && !isTwoFactorConfirmed;

    const isProtectedActionOpen = (action: ProtectedAction) =>
        protectedAction === action && !isTwoFactorCodeRequired;

    const handleProtectedActionOpenChange =
        (action: ProtectedAction) => (isOpen: boolean) =>
            setProtectedAction(isOpen ? action : null);

    const handleOpenProtectedAction = (action: ProtectedAction) => {
        if (!twoFactorEnabled) {
            setProtectedAction(action);

            return;
        }

        router.reload({
            only: ['isTwoFactorConfirmed'],
            onSuccess: () => setProtectedAction(action),
        });
    };

    const handleSetUpTwoFactor = () => {
        router.visit(enableTwoFactor(), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsEnablingTwoFactor(true),
            onSuccess: () => setIsSettingUpTwoFactor(true),
            onFinish: () => setIsEnablingTwoFactor(false),
        });
    };

    return (
        <>
            <PageHead
                title="Settings"
                description="Manage your notification preferences, email address, password and two-factor authentication."
                noIndex
            />

            <div className="flex flex-col gap-6">
                <section className="flex flex-col gap-0.5">
                    <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                        Settings
                    </h1>
                    <p className="text-sm leading-5 font-medium text-gray-700 dark:text-dark-200">
                        Notification preferences, account security and the{' '}
                        {terms.plural} linked to your account.
                    </p>
                </section>

                <div className="flex flex-col sm:gap-6">
                    <SettingsCard
                        title="Notifications"
                        icon={EmailActionEditIcon}
                        className="sm:px-2 sm:pt-3 sm:pb-2"
                    >
                        <NotificationSettingsSummary
                            isAvailable={notificationsAvailable}
                            preferences={notificationPreferences}
                            notifyByEmail={notifyByEmail}
                            chatWebhooks={chatWebhooks}
                            onManage={() => setIsManagingNotifications(true)}
                        />
                    </SettingsCard>

                    <SettingsCard
                        title="Account & Security"
                        icon={ProtectionShieldIcon}
                        className="flex flex-col gap-3 *:not-last:border-b *:not-last:border-gray-300 *:not-last:pb-3 sm:px-6 sm:pt-3 sm:pb-4 dark:*:not-last:border-dark-700"
                    >
                        <SettingsRow
                            title="Email address"
                            badge={
                                isEmailVerified
                                    ? { label: 'Verified', variant: 'success' }
                                    : {
                                          label: 'Unverified',
                                          variant: 'warning',
                                      }
                            }
                            description={auth.user.email}
                            action={
                                <Button
                                    variant="secondary"
                                    onClick={() =>
                                        handleOpenProtectedAction(
                                            'change-email',
                                        )
                                    }
                                >
                                    Change email
                                </Button>
                            }
                        />
                        <SettingsRow
                            title="Password"
                            description="Change the password you use to sign in."
                            action={
                                <Button
                                    variant="secondary"
                                    onClick={() =>
                                        handleOpenProtectedAction(
                                            'change-password',
                                        )
                                    }
                                >
                                    Change password
                                </Button>
                            }
                        />
                        <SettingsRow
                            title="Two-Factor Authentication"
                            badge={
                                twoFactorEnabled
                                    ? { label: 'Enabled', variant: 'success' }
                                    : { label: 'Disabled', variant: 'warning' }
                            }
                            description="Add an extra layer of security to your account by requiring a second factor at sign-in."
                            action={
                                twoFactorEnabled ? (
                                    <Button
                                        variant="secondary"
                                        onClick={() =>
                                            setIsDisablingTwoFactor(true)
                                        }
                                    >
                                        Disable
                                    </Button>
                                ) : (
                                    <Button
                                        variant="secondary"
                                        onClick={handleSetUpTwoFactor}
                                        disabled={isEnablingTwoFactor}
                                    >
                                        Set Up
                                    </Button>
                                )
                            }
                        />
                        {twoFactorEnabled && (
                            <SettingsRow
                                title="Recovery Codes"
                                description="Use recovery codes to access your account if you lose access to your authenticator app."
                                action={
                                    <Button
                                        variant="secondary"
                                        onClick={() =>
                                            handleOpenProtectedAction(
                                                'view-recovery-codes',
                                            )
                                        }
                                    >
                                        View
                                    </Button>
                                }
                            />
                        )}
                    </SettingsCard>

                    <SettingsCard
                        title="Danger Zone"
                        icon={ShieldWarningIcon}
                        iconClassName="text-red-400 dark:[&_path[fill]]:fill-red-900"
                        className="sm:px-6 sm:pt-3 sm:pb-4"
                    >
                        <SettingsRow
                            title="Delete Account"
                            description={`Unclaims all your ${terms.plural} and stops every notification. This can't be undone.`}
                            action={
                                <Button
                                    onClick={() =>
                                        handleOpenProtectedAction(
                                            'delete-account',
                                        )
                                    }
                                    className="bg-red-100 text-red-400 hover:bg-red-400 hover:text-white focus-visible:ring-red-400/50 dark:bg-red-400 dark:text-white dark:hover:bg-red-500"
                                >
                                    <DeleteIcon aria-hidden="true" />
                                    Delete account
                                </Button>
                            }
                        />
                    </SettingsCard>
                </div>
            </div>

            <NotificationPreferencesPanel
                isAvailable={notificationsAvailable}
                preferences={notificationPreferences}
                notifyByEmail={notifyByEmail}
                chatWebhooks={chatWebhooks}
                open={isManagingNotifications}
                onOpenChange={setIsManagingNotifications}
            />
            <ChangeEmailPanel
                currentEmail={auth.user.email}
                open={isProtectedActionOpen('change-email')}
                onOpenChange={handleProtectedActionOpenChange('change-email')}
            />
            <ChangePasswordPanel
                open={isProtectedActionOpen('change-password')}
                onOpenChange={handleProtectedActionOpenChange(
                    'change-password',
                )}
            />
            <TwoFactorSetupPanel
                open={isSettingUpTwoFactor}
                onOpenChange={setIsSettingUpTwoFactor}
            />
            <RecoveryCodesPanel
                open={isProtectedActionOpen('view-recovery-codes')}
                onOpenChange={handleProtectedActionOpenChange(
                    'view-recovery-codes',
                )}
            />
            <TwoFactorCodeModal
                open={isDisablingTwoFactor}
                onOpenChange={setIsDisablingTwoFactor}
                title="Disable Two-Factor Authentication"
                description="Your account will only be protected by your password."
                submitLabel="Disable 2FA"
                submitVariant="destructive"
                route={disableConfirmed()}
                onSuccess={() => setIsDisablingTwoFactor(false)}
            />
            <DeleteAccountModal
                open={isProtectedActionOpen('delete-account')}
                onOpenChange={handleProtectedActionOpenChange('delete-account')}
            />
            <TwoFactorCodeModal
                open={protectedAction !== null && isTwoFactorCodeRequired}
                onOpenChange={(isOpen) => {
                    if (!isOpen) {
                        setProtectedAction(null);
                    }
                }}
                title="Verify It's You"
                submitLabel="Continue"
                route={confirmAccess()}
            />
        </>
    );
}
