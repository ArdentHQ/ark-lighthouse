import { useEffect, useRef, useState } from 'react';
import { useClipboard } from '@/hooks/use-clipboard';

export type UseCopyFeedbackReturn = [boolean, (text: string) => Promise<void>];

/**
 * Copy text to the clipboard and flag it as copied for a short moment so the
 * trigger can confirm the action.
 */
export function useCopyFeedback(duration = 2000): UseCopyFeedbackReturn {
    const [, copyToClipboard] = useClipboard();
    const [isCopied, setIsCopied] = useState(false);
    const resetTimeout = useRef<number | undefined>(undefined);

    useEffect(() => () => window.clearTimeout(resetTimeout.current), []);

    const copy = async (text: string): Promise<void> => {
        if (!(await copyToClipboard(text))) {
            return;
        }

        setIsCopied(true);
        window.clearTimeout(resetTimeout.current);
        resetTimeout.current = window.setTimeout(
            () => setIsCopied(false),
            duration,
        );
    };

    return [isCopied, copy];
}
