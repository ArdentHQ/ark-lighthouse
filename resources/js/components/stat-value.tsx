type StatValueProperties = {
    value: string;
    suffix?: string;
};

export function StatValue({ value, suffix }: StatValueProperties) {
    return (
        <span>
            {value}
            {suffix && (
                <span className="relative -top-[0.5em] text-[0.645em] leading-none text-gray-700">
                    {suffix}
                </span>
            )}
        </span>
    );
}
