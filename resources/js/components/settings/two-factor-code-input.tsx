import { OTPInput, OTPInputContext, REGEXP_ONLY_DIGITS } from 'input-otp';
import { useContext } from 'react';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { cn } from '@/lib/utils';

type TwoFactorCodeInputProperties = {
    id?: string;
    value: string;
    onChange: (value: string) => void;
    disabled?: boolean;
    autoFocus?: boolean;
    hasError?: boolean;
    /** Stretches the slots to fill the available width. */
    isFullWidth?: boolean;
};

export function TwoFactorCodeInput({
    id,
    value,
    onChange,
    disabled,
    autoFocus,
    hasError = false,
    isFullWidth = false,
}: TwoFactorCodeInputProperties) {
    return (
        <OTPInput
            id={id}
            maxLength={OTP_MAX_LENGTH}
            value={value}
            onChange={onChange}
            pattern={REGEXP_ONLY_DIGITS}
            disabled={disabled}
            autoFocus={autoFocus}
            aria-invalid={hasError ? true : undefined}
            containerClassName={cn(
                'flex items-center gap-2 has-disabled:opacity-50',
                isFullWidth && 'w-full',
            )}
            className="disabled:cursor-not-allowed"
        >
            {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                <TwoFactorCodeSlot
                    key={index}
                    index={index}
                    hasError={hasError}
                    isFullWidth={isFullWidth}
                />
            ))}
        </OTPInput>
    );
}

function TwoFactorCodeSlot({
    index,
    hasError,
    isFullWidth,
}: {
    index: number;
    hasError: boolean;
    isFullWidth: boolean;
}) {
    const { char, hasFakeCaret, isActive } =
        useContext(OTPInputContext).slots[index];

    return (
        <div
            className={cn(
                'relative flex h-9 w-9.5 items-center justify-center rounded border border-gray-400 bg-white text-sm leading-5 text-gray-900 transition-default sm:h-11 sm:w-12 sm:text-base sm:leading-6 dark:border-dark-500 dark:bg-dark-900 dark:text-dark-50',
                isActive &&
                    'border-blue-600 ring-3 ring-blue-200 dark:border-dark-blue-500 dark:ring-dark-blue-700',
                hasError && 'border-red-400 dark:border-red-400',
                hasError && isActive && 'ring-red-100 dark:ring-red-800',
                isFullWidth && 'w-auto flex-1 sm:w-auto',
            )}
        >
            {char}
            {hasFakeCaret && (
                <span className="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <span className="h-4 w-px animate-caret-blink bg-gray-900 duration-1000 dark:bg-dark-50" />
                </span>
            )}
        </div>
    );
}
