import { PageHead } from '@/components/page-head';

type LegalProperties = {
    title: string;
    description: string;
    contentHtml: string;
};

export default function Legal({
    title,
    description,
    contentHtml,
}: LegalProperties) {
    return (
        <>
            <PageHead title={title} description={description} />

            <article className="mx-auto flex w-full max-w-200 flex-col gap-4">
                <h1 className="text-2xl leading-9 font-semibold text-gray-900 md:text-4xl md:leading-13 dark:text-dark-50">
                    {title}
                </h1>
                <div
                    className="markdown-content legal-content text-gray-700 dark:text-dark-200"
                    dangerouslySetInnerHTML={{ __html: contentHtml }}
                />
            </article>
        </>
    );
}
