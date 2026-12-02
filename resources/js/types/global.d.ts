import type { Auth } from '@/types/auth';
import type { NetworkTerms } from '@/types/network';

declare module 'react' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            network: NetworkTerms;
            signMessageGuideUrl: string;
            auth: Auth;
            unclaimedDelegates: string[];
            unreadNotificationsCount: number;
            [key: string]: unknown;
        };
    }
}
