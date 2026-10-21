export function HomeHero() {
    return (
        <section className="flex flex-col gap-2 sm:gap-0">
            <h1 className="flex flex-wrap gap-x-2 text-[32px] leading-11.5 font-bold text-gray-900 md:gap-x-4 md:text-5xl md:leading-17 lg:text-6xl lg:leading-21">
                <span>Find Your</span>{' '}
                <span className="relative isolate inline-block pr-2.25 pl-3 text-blue-800 md:pr-3.5 lg:pl-3.75">
                    <span
                        aria-hidden="true"
                        className="absolute inset-x-0.75 top-[0.4375em] -z-10 h-[0.73em] bg-blue-100 md:inset-x-1"
                    />
                    <span
                        aria-hidden="true"
                        className="absolute top-[0.4375em] left-0.5 h-[0.73em] w-0.5 rounded-full bg-blue-600 md:left-0.75"
                    >
                        <span className="absolute -bottom-0.75 left-1/2 size-1.5 -translate-x-1/2 rounded-full bg-blue-600 md:-bottom-1 md:size-2" />
                    </span>
                    <span
                        aria-hidden="true"
                        className="absolute top-[0.4375em] right-0.5 h-[0.73em] w-0.5 rounded-full bg-blue-600 md:right-0.75"
                    >
                        <span className="absolute -top-0.75 left-1/2 size-1.5 -translate-x-1/2 rounded-full bg-blue-600 md:-top-1 md:size-2 lg:-top-1.25" />
                    </span>
                    Delegate
                </span>
            </h1>

            <p className="max-w-170 text-sm leading-5 text-gray-700 md:text-lg md:leading-7.5">
                Claim your delegate to receive Core update notices, milestone
                alerts, and other important information for node operators.
            </p>
        </section>
    );
}
