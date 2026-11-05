import type { ReactNode } from 'react';
export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    title?: string;
    message: string;
};

export type AuthLayoutProps = {
    children?: ReactNode;
    name?: string;
    title?: string;
    description?: string;
};
