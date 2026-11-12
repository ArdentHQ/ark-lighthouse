import type { ComponentPropsWithoutRef, FocusEvent, ReactNode } from 'react';
import { useId, useState } from 'react';
import { FieldErrorHint } from '@/components/auth/field-error-hint';
import { cn } from '@/lib/utils';

export type AuthInputProperties = ComponentPropsWithoutRef<'input'> & {
    error?: string;
    status?: ReactNode;
};

export const authInputClassName =
    'h-9 w-full rounded border border-gray-400 bg-white pl-4 text-sm leading-5 text-gray-900 outline-none transition-default placeholder:text-gray-500 hover:border-blue-400 hover:ring-3 hover:ring-gray-200 focus:border-blue-600 focus:ring-3 focus:ring-blue-200 aria-invalid:border-red-400 aria-invalid:hover:border-red-400 aria-invalid:hover:ring-red-100 aria-invalid:focus:border-red-400 aria-invalid:focus:ring-red-100 disabled:cursor-not-allowed disabled:border-gray-300 disabled:bg-gray-100 disabled:text-gray-700 disabled:ring-0 sm:h-11 sm:text-base sm:leading-6 dark:border-dark-500 dark:bg-dark-900 dark:text-dark-50 dark:placeholder:text-dark-500 dark:hover:border-dark-blue-600 dark:hover:ring-dark-blue-800 dark:hover:placeholder:text-gray-500 dark:focus:border-dark-blue-600 dark:focus:ring-dark-blue-800 dark:aria-invalid:border-red-400 dark:aria-invalid:hover:border-red-400 dark:aria-invalid:hover:ring-red-800 dark:aria-invalid:focus:border-red-400 dark:aria-invalid:focus:ring-red-800 dark:disabled:border-dark-700 dark:disabled:bg-dark-800 dark:disabled:text-dark-200';

/**
 * Tracks focus on an auth field so its error hint can stay visible while the
 * user is typing in it.
 */
export function useFieldFocus({
    onFocus,
    onBlur,
}: Pick<AuthInputProperties, 'onFocus' | 'onBlur'>): {
    isFocused: boolean;
    handleFocus: (event: FocusEvent<HTMLInputElement>) => void;
    handleBlur: (event: FocusEvent<HTMLInputElement>) => void;
} {
    const [isFocused, setIsFocused] = useState(false);

    return {
        isFocused,
        handleFocus: (event) => {
            setIsFocused(true);
            onFocus?.(event);
        },
        handleBlur: (event) => {
            setIsFocused(false);
            onBlur?.(event);
        },
    };
}

export function AuthInput({
    error,
    status,
    className,
    onFocus,
    onBlur,
    ...props
}: AuthInputProperties) {
    const errorId = useId();
    const { isFocused, handleFocus, handleBlur } = useFieldFocus({
        onFocus,
        onBlur,
    });

    return (
        <div className="relative">
            <input
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
                onFocus={handleFocus}
                onBlur={handleBlur}
                className={cn(
                    authInputClassName,
                    error || status ? 'pr-9 sm:pr-10' : 'pr-1.5 sm:pr-2.5',
                    className,
                )}
                {...props}
            />
            {!error && status && (
                <span className="absolute top-1/2 right-2.5 flex -translate-y-1/2 sm:right-3">
                    {status}
                </span>
            )}
            {error && (
                <>
                    <span id={errorId} className="sr-only">
                        {error}
                    </span>
                    <span className="absolute top-1/2 right-2.5 -translate-y-1/2">
                        <FieldErrorHint
                            message={error}
                            isFieldFocused={isFocused}
                        />
                    </span>
                </>
            )}
        </div>
    );
}
