import { PasswordInput } from '@/components/form/password-input';
import { PasswordRequirements } from '@/components/form/password-requirements';
import { cn } from '@/lib/utils';

type PasswordWithRequirementsProperties = React.ComponentProps<
    typeof PasswordInput
> & {
    value: string;
    containerClassName?: string;
};

/**
 * New password field with the live checklist of the password rules attached
 * below it. Unmet rules turn red while the field shows an error.
 */
export function PasswordWithRequirements({
    value,
    error,
    containerClassName,
    className,
    ...props
}: PasswordWithRequirementsProperties) {
    return (
        <div
            className={cn(
                'flex flex-col gap-2 rounded bg-gray-200 pb-2 ring-1 ring-gray-400 ring-inset dark:bg-dark-950 dark:ring-dark-500',
                containerClassName,
            )}
        >
            <PasswordInput
                value={value}
                error={error}
                className={cn('rounded-b-none dark:border-dark-500', className)}
                {...props}
            />
            <PasswordRequirements
                password={value}
                hasError={error !== undefined}
                className="px-4"
            />
        </div>
    );
}
