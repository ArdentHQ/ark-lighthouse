import { Eye } from 'lucide-react';
import { useId, useState } from 'react';
import ViewOffIcon from '@/../images/icons/view-off.svg?react';
import { FieldErrorHint } from '@/components/form/field-error-hint';
import type { InputProperties } from '@/components/form/input';
import { inputClassName, useFieldFocus } from '@/components/form/input';
import { cn } from '@/lib/utils';

type PasswordInputProperties = Omit<InputProperties, 'type'>;

export function PasswordInput({
    error,
    status,
    className,
    disabled,
    onFocus,
    onBlur,
    ...props
}: PasswordInputProperties) {
    const errorId = useId();
    const [isVisible, setIsVisible] = useState(false);
    const { isFocused, handleFocus, handleBlur } = useFieldFocus({
        onFocus,
        onBlur,
    });

    return (
        <div className="group/password relative">
            <input
                type={isVisible ? 'text' : 'password'}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
                disabled={disabled}
                onFocus={handleFocus}
                onBlur={handleBlur}
                className={cn(
                    inputClassName,
                    'group-hover/password:not-focus:ring-gray-200 group-hover/password:not-focus:enabled:border-blue-400 group-hover/password:not-focus:enabled:ring-3 aria-invalid:group-hover/password:not-focus:border-red-400 aria-invalid:group-hover/password:not-focus:ring-red-100 dark:group-hover/password:not-focus:ring-dark-blue-800 dark:group-hover/password:not-focus:enabled:border-dark-blue-600 dark:aria-invalid:group-hover/password:not-focus:border-red-400 dark:aria-invalid:group-hover/password:not-focus:ring-red-800',
                    error || status ? 'pr-15' : 'pr-11',
                    className,
                )}
                {...props}
            />
            {error && (
                <span id={errorId} className="sr-only">
                    {error}
                </span>
            )}
            <div className="absolute top-1/2 right-1.5 flex -translate-y-1/2 items-center gap-2 sm:right-2.5">
                {error ? (
                    <FieldErrorHint
                        message={error}
                        isFieldFocused={isFocused}
                    />
                ) : (
                    status
                )}
                <button
                    type="button"
                    disabled={disabled}
                    onClick={() => setIsVisible((visible) => !visible)}
                    aria-label="Show password"
                    aria-pressed={isVisible}
                    className={cn(
                        'flex cursor-pointer rounded p-1 outline-none transition-default hover:bg-gray-300 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 disabled:cursor-not-allowed disabled:hover:bg-transparent disabled:hover:text-blue-gray-300 dark:text-dark-200 dark:hover:bg-dark-700 dark:hover:text-dark-50 dark:disabled:hover:text-dark-200',
                        isFocused ? 'text-gray-700' : 'text-blue-gray-300',
                    )}
                >
                    <span className="flex size-4 items-center justify-center">
                        {isVisible ? (
                            <Eye
                                aria-hidden="true"
                                className="size-4"
                                strokeWidth={1.6}
                            />
                        ) : (
                            <ViewOffIcon aria-hidden="true" />
                        )}
                    </span>
                </button>
            </div>
        </div>
    );
}
