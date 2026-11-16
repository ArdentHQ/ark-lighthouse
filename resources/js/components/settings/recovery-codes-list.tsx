import { toast } from 'sonner';
import ArrowDownBracketIcon from '@/../images/icons/arrow-down-bracket.svg?react';
import CopyIcon from '@/../images/icons/copy.svg?react';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { useClipboard } from '@/hooks/use-clipboard';

const PLACEHOLDER_COUNT = 8;

type RecoveryCodesListProperties = {
    codes: string[];
};

export function RecoveryCodesList({ codes }: RecoveryCodesListProperties) {
    const [, copy] = useClipboard();
    const hasCodes = codes.length > 0;
    const codesText = codes.join('\n');

    const handleCopy = async () => {
        if (await copy(codesText)) {
            toast.success('Recovery codes copied to clipboard');
        }
    };

    const handleDownload = () => {
        const url = URL.createObjectURL(
            new Blob([codesText], { type: 'text/plain' }),
        );
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = 'ark-lighthouse-recovery-codes.txt';
        anchor.click();
        URL.revokeObjectURL(url);
    };

    return (
        <div className="flex flex-col gap-2 rounded-xl border border-gray-300 bg-white px-4 pt-3 pb-4 dark:border-dark-700 dark:bg-dark-900">
            <p className="text-sm leading-5 text-gray-700 dark:text-dark-200">
                Keep these codes somewhere safe. Each code can be used once to
                access your account if you lose access to your authenticator
                app.
            </p>
            <ul
                aria-busy={!hasCodes}
                className="grid grid-cols-1 gap-2 sm:grid-cols-2"
            >
                {hasCodes
                    ? codes.map((code) => (
                          <li
                              key={code}
                              className="flex h-9 items-center justify-center rounded-lg border border-gray-300 px-3 text-sm leading-5 font-medium text-blue-gray-700 dark:border-dark-700 dark:text-dark-200"
                          >
                              {code}
                          </li>
                      ))
                    : Array.from({ length: PLACEHOLDER_COUNT }, (_, index) => (
                          <li key={index}>
                              <Skeleton className="h-9 rounded-lg" />
                          </li>
                      ))}
            </ul>
            <div className="flex items-center justify-end gap-2">
                <Button
                    type="button"
                    variant="link"
                    onClick={handleCopy}
                    disabled={!hasCodes}
                    className="disabled:bg-transparent"
                >
                    <CopyIcon aria-hidden="true" />
                    Copy
                </Button>
                <span
                    aria-hidden="true"
                    className="h-4 w-px bg-gray-300 dark:bg-dark-700"
                />
                <Button
                    type="button"
                    variant="link"
                    onClick={handleDownload}
                    disabled={!hasCodes}
                    className="disabled:bg-transparent"
                >
                    <ArrowDownBracketIcon aria-hidden="true" />
                    Download
                </Button>
            </div>
        </div>
    );
}
