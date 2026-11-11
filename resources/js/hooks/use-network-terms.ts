import { usePage } from '@inertiajs/react';
import type { NetworkTerms } from '@/types';

export function useNetworkTerms(): NetworkTerms {
    return usePage().props.network;
}
