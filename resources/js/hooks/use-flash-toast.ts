import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { showNotificationToast } from '@/components/notification-toast';
import type { FlashToast } from '@/types/ui';

export function useFlashToast(): void {
    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (!data) {
                return;
            }

            if (data.title !== undefined) {
                showNotificationToast({
                    title: data.title,
                    message: data.message,
                    variant: data.type,
                });

                return;
            }

            toast[data.type](data.message);
        });
    }, []);
}
