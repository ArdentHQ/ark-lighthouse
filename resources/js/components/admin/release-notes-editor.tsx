import type {
    ComponentPropsWithoutRef,
    FunctionComponent,
    SVGProps,
} from 'react';
import { useRef } from 'react';
import AngleBracketsIcon from '@/../images/icons/angle-brackets.svg?react';
import ListBulletsIcon from '@/../images/icons/list-bullets.svg?react';
import ListNumbersIcon from '@/../images/icons/list-numbers.svg?react';
import TextBoldIcon from '@/../images/icons/text-bold.svg?react';
import TextItalicIcon from '@/../images/icons/text-italic.svg?react';
import { applyMarkdownFormat } from '@/lib/markdown';
import type { MarkdownFormat } from '@/lib/markdown';
import { cn } from '@/lib/utils';

type ReleaseNotesEditorProperties = Omit<
    ComponentPropsWithoutRef<'textarea'>,
    'value' | 'onChange'
> & {
    value: string;
    onChange: (value: string) => void;
};

type FormatButtonProperties = {
    label: string;
    icon: FunctionComponent<SVGProps<SVGSVGElement>>;
    onClick: () => void;
};

const formatActions: {
    format: MarkdownFormat;
    label: string;
    icon: FunctionComponent<SVGProps<SVGSVGElement>>;
}[] = [
    { format: 'italic', label: 'Italic', icon: TextItalicIcon },
    { format: 'bold', label: 'Bold', icon: TextBoldIcon },
    { format: 'code', label: 'Code', icon: AngleBracketsIcon },
    { format: 'bulletList', label: 'Bulleted list', icon: ListBulletsIcon },
    { format: 'numberedList', label: 'Numbered list', icon: ListNumbersIcon },
];

function FormatButton({ label, icon: Icon, onClick }: FormatButtonProperties) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            onClick={onClick}
            className="flex size-6 cursor-pointer items-center justify-center rounded text-gray-700 outline-none transition-default hover:bg-gray-200 hover:text-gray-900 focus-visible:ring-3 focus-visible:ring-blue-600/50 dark:text-dark-200 dark:hover:bg-dark-800 dark:hover:text-dark-50"
        >
            <Icon />
        </button>
    );
}

export function ReleaseNotesEditor({
    value,
    onChange,
    className,
    ...props
}: ReleaseNotesEditorProperties) {
    const textareaReference = useRef<HTMLTextAreaElement>(null);

    function handleFormat(format: MarkdownFormat): void {
        const textarea = textareaReference.current;

        if (textarea === null) {
            return;
        }

        const formatted = applyMarkdownFormat(
            {
                value,
                selectionStart: textarea.selectionStart,
                selectionEnd: textarea.selectionEnd,
            },
            format,
        );

        onChange(formatted.value);

        requestAnimationFrame(() => {
            textarea.focus();
            textarea.setSelectionRange(
                formatted.selectionStart,
                formatted.selectionEnd,
            );
        });
    }

    return (
        <div className="flex flex-col">
            <div
                role="toolbar"
                aria-label="Formatting"
                className="flex gap-2 rounded-t border-x border-t border-gray-400 bg-gray-100 px-3 py-1 dark:border-dark-500 dark:bg-dark-950"
            >
                {formatActions.map((action) => (
                    <FormatButton
                        key={action.format}
                        label={action.label}
                        icon={action.icon}
                        onClick={() => handleFormat(action.format)}
                    />
                ))}
            </div>
            <textarea
                ref={textareaReference}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className={cn(
                    'min-h-[91px] w-full resize-y rounded-b border border-gray-400 bg-white px-4 py-2 text-sm leading-5 text-gray-900 outline-none transition-default placeholder:text-gray-500 hover:border-blue-400 focus:border-blue-600 focus:ring-3 focus:ring-blue-200 aria-invalid:border-red-400 sm:py-2.5 sm:text-base sm:leading-6 dark:border-dark-500 dark:bg-dark-900 dark:text-dark-200 dark:placeholder:text-dark-500 dark:hover:border-dark-blue-600 dark:focus:border-dark-blue-500 dark:focus:ring-dark-blue-700 dark:aria-invalid:border-red-400',
                    className,
                )}
                {...props}
            />
        </div>
    );
}
