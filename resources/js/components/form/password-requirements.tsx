import CheckIcon from '@/../images/icons/check.svg?react';
import RulePendingIcon from '@/../images/icons/rule-pending.svg?react';
import { cn } from '@/lib/utils';

type PasswordRequirement = {
    label: string;
    isMetBy: (password: string) => boolean;
};

/**
 * Mirrors the production `Password::defaults()` rules in AppServiceProvider,
 * except the breached-password check, which only the server can run.
 */
const PASSWORD_REQUIREMENTS: PasswordRequirement[] = [
    {
        label: 'At least 12 characters',
        isMetBy: (password) => password.length >= 12,
    },
    {
        label: 'One lowercase letter',
        isMetBy: (password) => /\p{Ll}/u.test(password),
    },
    {
        label: 'One uppercase letter',
        isMetBy: (password) => /\p{Lu}/u.test(password),
    },
    { label: 'One number', isMetBy: (password) => /\p{N}/u.test(password) },
    {
        label: 'One special character',
        isMetBy: (password) => /[\p{Z}\p{S}\p{P}]/u.test(password),
    },
];

export function meetsPasswordRequirements(password: string): boolean {
    return PASSWORD_REQUIREMENTS.every((requirement) =>
        requirement.isMetBy(password),
    );
}

type PasswordRequirementsProperties = {
    password: string;
    hasError?: boolean;
    className?: string;
};

export function PasswordRequirements({
    password,
    hasError = false,
    className,
}: PasswordRequirementsProperties) {
    return (
        <ul
            aria-label="Password requirements"
            className={cn(
                'grid gap-y-1 sm:grid-flow-col sm:grid-rows-3 sm:justify-start sm:gap-x-8',
                className,
            )}
        >
            {PASSWORD_REQUIREMENTS.map((requirement) => (
                <PasswordRequirementItem
                    key={requirement.label}
                    label={requirement.label}
                    isMet={requirement.isMetBy(password)}
                    hasError={hasError}
                />
            ))}
        </ul>
    );
}

type PasswordRequirementItemProperties = {
    label: string;
    isMet: boolean;
    hasError: boolean;
};

function PasswordRequirementItem({
    label,
    isMet,
    hasError,
}: PasswordRequirementItemProperties) {
    return (
        <li className="flex items-center gap-2 text-xs leading-4 font-medium text-gray-700 dark:text-dark-200">
            <span
                className={cn(
                    'flex size-3 items-center justify-center',
                    isMet
                        ? 'text-green-700 dark:text-green-500'
                        : 'text-gray-300 dark:text-dark-900',
                )}
            >
                {isMet ? (
                    <CheckIcon aria-hidden="true" />
                ) : (
                    <RulePendingIcon aria-hidden="true" />
                )}
            </span>
            <span
                className={cn(
                    isMet && 'line-through',
                    !isMet && hasError && 'text-red-400',
                )}
            >
                {label}
            </span>
            <span className="sr-only">{isMet ? '(met)' : '(not met)'}</span>
        </li>
    );
}
