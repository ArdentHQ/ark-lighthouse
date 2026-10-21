type ChevronDownIconProperties = React.ComponentPropsWithoutRef<'svg'>;

export function ChevronDownIcon(properties: ChevronDownIconProperties) {
    return (
        <svg
            width="12"
            height="12"
            viewBox="0 0 12 12"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            {...properties}
        >
            <path
                d="M10 4.09961L6.2 7.89961C6.1 7.99961 5.9 7.99961 5.8 7.89961L2 4.09961"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
