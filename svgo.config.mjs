/**
 * Light and dark illustrations are inlined side by side through `?react`,
 * so every id is prefixed with its file name to keep them unique per page.
 *
 * @type {import('svgo').Config}
 */
export default {
    multipass: true,
    plugins: [
        'preset-default',
        {
            name: 'prefixIds',
            params: {
                prefixClassNames: false,
            },
        },
    ],
};
