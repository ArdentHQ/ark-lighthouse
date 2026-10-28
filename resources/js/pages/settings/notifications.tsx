import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import NotificationController from '@/actions/App/Http/Controllers/Settings/NotificationController';
import { edit } from '@/routes/notifications';

type NotificationPreferences = {
    notify_milestone_reminders: boolean;
    notify_releases: boolean;
};

type NotificationsProperties = {
    preferences: NotificationPreferences;
};

type NotificationOptionProperties = {
    id: string;
    title: string;
    description: string;
    checked: boolean;
    disabled?: boolean;
    onCheckedChange?: (checked: boolean) => void;
};

export default function Notifications({
    preferences,
}: NotificationsProperties) {
    const { data, setData, submit, processing } =
        useForm<NotificationPreferences>(preferences);

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        submit(NotificationController.update(), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Notification settings" />

            <h1 className="sr-only">Notification settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Notifications"
                    description="Choose which emails you want to receive"
                />

                <form onSubmit={handleSubmit} className="space-y-6">
                    <div className="space-y-4">
                        <NotificationOption
                            id="notify_mandatory_releases"
                            title="Mandatory Releases"
                            description="Network upgrades your nodes need before the milestone activates. These are always sent."
                            checked
                            disabled
                        />
                        <NotificationOption
                            id="notify_releases"
                            title="Releases"
                            description="Every new release published for your delegates."
                            checked={data.notify_releases}
                            onCheckedChange={(checked) =>
                                setData('notify_releases', checked)
                            }
                        />
                        <NotificationOption
                            id="notify_milestone_reminders"
                            title="Milestone Reminder"
                            description="A reminder before an upcoming milestone activates."
                            checked={data.notify_milestone_reminders}
                            onCheckedChange={(checked) =>
                                setData('notify_milestone_reminders', checked)
                            }
                        />
                    </div>

                    <Button disabled={processing}>Save</Button>
                </form>
            </div>
        </>
    );
}

function NotificationOption({
    id,
    title,
    description,
    checked,
    disabled = false,
    onCheckedChange,
}: NotificationOptionProperties) {
    return (
        <div className="flex items-start gap-3">
            <Checkbox
                id={id}
                checked={checked}
                disabled={disabled}
                onCheckedChange={(state) => onCheckedChange?.(state === true)}
            />
            <div className="grid gap-1">
                <Label htmlFor={id}>{title}</Label>
                <p className="text-sm text-gray-500">{description}</p>
            </div>
        </div>
    );
}

Notifications.layout = {
    breadcrumbs: [
        {
            title: 'Notification settings',
            href: edit(),
        },
    ],
};
