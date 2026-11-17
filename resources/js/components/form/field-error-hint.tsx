import WarningIcon from '@/../images/icons/warning.svg?react';
import { FieldHint } from '@/components/form/field-hint';

type FieldErrorHintProperties = {
    message: string;
    isFieldFocused: boolean;
};

export function FieldErrorHint({
    message,
    isFieldFocused,
}: FieldErrorHintProperties) {
    return (
        <FieldHint
            message={message}
            icon={<WarningIcon />}
            isFieldFocused={isFieldFocused}
            className="text-yellow-900 dark:text-yellow-800"
        />
    );
}
