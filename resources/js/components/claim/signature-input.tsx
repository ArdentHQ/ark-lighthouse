import { useEffect, useRef, useState } from 'react';
import { FieldErrorHint } from '@/components/form/field-error-hint';

type SignatureInputProperties = Omit<
    React.ComponentPropsWithoutRef<'textarea'>,
    'id' | 'name'
> & {
    errorMessage?: string;
};

/**
 * Field for the signed claim message, growing with its content and showing
 * the verification error inline.
 */
export function SignatureInput({
    errorMessage,
    disabled,
    onInput,
    ...properties
}: SignatureInputProperties) {
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const [isFocused, setIsFocused] = useState(false);
    const hasError = errorMessage !== undefined;

    // `field-sizing: content` grows the field natively; this covers browsers that don't support it yet, up to the CSS max height.
    const growWithContent = () => {
        const textarea = textareaRef.current;

        if (!textarea || CSS.supports('field-sizing', 'content')) {
            return;
        }

        textarea.style.height = 'auto';
        textarea.style.height = `${textarea.scrollHeight + textarea.offsetHeight - textarea.clientHeight}px`;
    };

    // Move focus to the field once a failed verification re-enables it, so the error hint shows and is announced.
    useEffect(() => {
        if (errorMessage !== undefined && !disabled) {
            textareaRef.current?.focus();
        }
    }, [errorMessage, disabled]);

    return (
        <div className="relative">
            <textarea
                {...properties}
                ref={textareaRef}
                id="signature"
                name="signature"
                rows={1}
                disabled={disabled}
                onInput={(event) => {
                    growWithContent();
                    onInput?.(event);
                }}
                onFocus={() => setIsFocused(true)}
                onBlur={() => setIsFocused(false)}
                aria-invalid={hasError}
                aria-describedby={hasError ? 'signature-error' : undefined}
                placeholder="Paste your signature or the full JSON response"
                spellCheck={false}
                autoComplete="off"
                className="block field-sizing-content max-h-29 min-h-14 w-full resize-none overflow-y-auto rounded border border-gray-400 bg-white py-1.75 pr-10 pl-4 text-sm leading-5 text-gray-900 outline-none transition-default placeholder:text-gray-500 hover:border-blue-400 hover:ring-3 hover:ring-gray-200 focus:border-blue-600 focus:ring-3 focus:ring-blue-200 disabled:cursor-not-allowed disabled:border-gray-300 disabled:bg-gray-100 disabled:ring-0 aria-invalid:border-red-400 aria-invalid:hover:border-red-400 aria-invalid:hover:ring-red-100 aria-invalid:focus:border-red-400 aria-invalid:focus:ring-red-100 sm:max-h-35 sm:min-h-11 sm:py-2.25 sm:text-base sm:leading-6 dark:border-dark-500 dark:bg-dark-900 dark:text-dark-50 dark:placeholder:text-dark-500 dark:hover:border-dark-blue-600 dark:hover:ring-dark-blue-800 dark:focus:border-dark-blue-500 dark:focus:ring-dark-blue-700 dark:disabled:border-dark-500 dark:disabled:bg-dark-800 dark:disabled:text-dark-500 dark:aria-invalid:border-red-400 dark:aria-invalid:hover:border-red-400 dark:aria-invalid:hover:ring-red-800 dark:aria-invalid:focus:border-red-400 dark:aria-invalid:focus:ring-red-800"
            />

            {hasError && (
                <>
                    <span id="signature-error" className="sr-only">
                        {errorMessage}
                    </span>
                    <span className="absolute top-1/2 right-2.5 -translate-y-1/2">
                        <FieldErrorHint
                            message={errorMessage}
                            isFieldFocused={isFocused}
                        />
                    </span>
                </>
            )}
        </div>
    );
}
