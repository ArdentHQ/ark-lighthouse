import { Stat } from '@/components/stat';

type StatEmptyProperties = {
    label: string;
    expandsFrom?: 'sm' | 'md';
    footerClassName?: string;
};

export function StatEmpty({
    label,
    expandsFrom,
    footerClassName,
}: StatEmptyProperties) {
    return (
        <Stat
            label={label}
            value="-"
            footer={
                <span className="text-gray-500 dark:text-dark-500">N/A</span>
            }
            expandsFrom={expandsFrom}
            footerClassName={footerClassName}
        />
    );
}
