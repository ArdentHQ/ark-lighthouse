type ExternalLinkIconProperties = React.ComponentPropsWithoutRef<'svg'>;

export function ExternalLinkIcon(properties: ExternalLinkIconProperties) {
    return (
        <svg
            width="14.6"
            height="14.6"
            viewBox="0 0 14.6 14.6"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            {...properties}
        >
            <path
                d="M13.8 4.8V0.8H9.8M13.8 0.8L4.8 9.8M7.21667 2.8H1.71667C1.25833 2.8 0.8 3.25833 0.8 3.71667V12.8833C0.8 13.3417 1.25833 13.8 1.71667 13.8H10.8833C11.3417 13.8 11.8 13.3417 11.8 12.8833V7.38333"
                stroke="currentColor"
                strokeWidth="1.6"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
