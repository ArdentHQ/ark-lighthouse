<?php

declare(strict_types=1);

/**
 * The config file is read with the deployment's environment in place, so the
 * test sets one value and reads the file the way the framework boot does.
 *
 * @return array{ark: array{node_guides: list<array{title: string, url: string}>}, ...}
 */
function networkConfig(): array
{
    /** @var array{ark: array{node_guides: list<array{title: string, url: string}>}, ...} $config */
    $config = require base_path('config/services.php');

    return $config;
}

it('should show the default guide links when the deployment sets none', function () {
    expect(networkConfig()['ark']['node_guides'])
        ->toHaveCount(3)
        ->and(networkConfig()['ark']['node_guides'][0]['url'])
        ->toBe('https://docs.mainsailhq.com/mainsail/installation/using-the-install-script');
});

it('should show the guide links the deployment sets and drop the unreadable ones', function () {
    $_SERVER['ARK_NODE_GUIDES'] = 'Network endpoints=https://docs.mainsailhq.com/mainsail/installation/networks;Broken';
    $guides = networkConfig()['ark']['node_guides'];
    unset($_SERVER['ARK_NODE_GUIDES']);

    expect($guides)->toBe([[
        'title' => 'Network endpoints',
        'url' => 'https://docs.mainsailhq.com/mainsail/installation/networks',
    ]]);
});

it('should fall back to the default guide links when the deployment sets something unreadable', function () {
    $_SERVER['ARK_NODE_GUIDES'] = 'no equals sign here';
    $guides = networkConfig()['ark']['node_guides'];
    unset($_SERVER['ARK_NODE_GUIDES']);

    expect($guides)->toHaveCount(3);
});
