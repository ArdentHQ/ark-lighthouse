import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { useState } from 'react';

import DeleteIcon from '@/../images/icons/delete.svg?react';
import EmailActionEditIcon from '@/../images/icons/email-action-edit.svg?react';
import ProtectionShieldIcon from '@/../images/icons/protection-shield.svg?react';
import ShieldWarningIcon from '@/../images/icons/shield-warning.svg?react';
import { ChangeEmailPanel } from '@/components/settings/change-email-panel';
import { ChangePasswordPanel } from '@/components/settings/change-password-panel';
import { DeleteAccountModal } from '@/components/settings/delete-account-modal';
import { DisableTwoFactorModal } from '@/components/settings/disable-two-factor-modal';
import { NotificationPreferencesPanel } from '@/components/settings/notification-preferences-panel';
import { NotificationSettingsSummary } from '@/components/settings/notification-settings-summary';
import { RecoveryCodesPanel } from '@/components/settings/recovery-codes-panel';
import { SettingsCard } from '@/components/settings/settings-card';
import { SettingsRow } from '@/components/settings/settings-row';
import { TwoFactorSetupPanel } from '@/components/settings/two-factor-setup-panel';
import { Button } from '@/components/ui/button';
import { useNetworkTerms } from '@/hooks/use-network-terms';
import type { ChatWebhooks, NotificationPreferences } from '@/types';
import { enable as enableTwoFactor } from '@/routes/two-factor';

type SettingsProperties = {
    notificationPreferences: NotificationPreferences;
    twoFactorEnabled: boolean;
    chatWebhooks: ChatWebhooks;
};

export default function Settings({
    notificationPreferences,
    twoFactorEnabled,
    chatWebhooks,
}: SettingsProperties) {
    const terms = useNetworkTerms();
    const { auth } = usePage().props;
    const isEmailVerified = auth.user.email_verified_at !== null;
    const [isManagingNotifications, setIsManagingNotifications] =
        useState(false);
    const [isChangingEmail, setIsChangingEmail] = useState(false);
    const [isChangingPassword, setIsChangingPassword] = useState(false);
    const [isDeletingAccount, setIsDeletingAccount] = useState(false);
    const [isSettingUpTwoFactor, setIsSettingUpTwoFactor] = useState(false);
    const [isDisablingTwoFactor, setIsDisablingTwoFactor] = useState(false);
    const [isViewingRecoveryCodes, setIsViewingRecoveryCodes] = useState(false);
    const [isEnablingTwoFactor, setIsEnablingTwoFactor] = useState(false);

    setLayoutProps({ topSpacing: 'medium' });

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
            <Head title="Settings" />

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
                            preferences={notificationPreferences}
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
                                    onClick={() => setIsChangingEmail(true)}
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
                                    onClick={() => setIsChangingPassword(true)}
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
                                            setIsViewingRecoveryCodes(true)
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
                                    onClick={() => setIsDeletingAccount(true)}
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
                preferences={notificationPreferences}
                chatWebhooks={chatWebhooks}
                open={isManagingNotifications}
                onOpenChange={setIsManagingNotifications}
            />
            <ChangeEmailPanel
                currentEmail={auth.user.email}
                open={isChangingEmail}
                onOpenChange={setIsChangingEmail}
            />
            <ChangePasswordPanel
                open={isChangingPassword}
                onOpenChange={setIsChangingPassword}
            />
            <TwoFactorSetupPanel
                open={isSettingUpTwoFactor}
                onOpenChange={setIsSettingUpTwoFactor}
            />
            <RecoveryCodesPanel
                open={isViewingRecoveryCodes}
                onOpenChange={setIsViewingRecoveryCodes}
            />
            <DisableTwoFactorModal
                open={isDisablingTwoFactor}
                onOpenChange={setIsDisablingTwoFactor}
            />
            <DeleteAccountModal
                open={isDeletingAccount}
                onOpenChange={setIsDeletingAccount}
            />
        </>
    );
}
