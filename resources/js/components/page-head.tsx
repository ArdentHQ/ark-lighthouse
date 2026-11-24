import { Head, usePage } from '@inertiajs/react';

type PageHeadProperties = {
    title: string;
    description: string;
    noIndex?: boolean;
};

export function PageHead({
    title,
    description,
    noIndex = false,
}: PageHeadProperties) {
    const { name: appName } = usePage().props;
    const fullTitle = `${title} - ${appName}`;

    return (
        <Head title={title}>
            <meta
                head-key="description"
                name="description"
                content={description}
            />
            <meta head-key="og:title" property="og:title" content={fullTitle} />
            <meta
                head-key="og:description"
                property="og:description"
                content={description}
            />
            <meta
                head-key="twitter:title"
                name="twitter:title"
                content={fullTitle}
            />
            <meta
                head-key="twitter:description"
                name="twitter:description"
                content={description}
            />
            {noIndex && (
                <meta
                    head-key="robots"
                    name="robots"
                    content="noindex, nofollow"
                />
            )}
        </Head>
    );
}
