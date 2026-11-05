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

it('should name the guide links itself when the deployment sets no addresses', function () {
    $guides = networkConfig()['ark']['node_guides'];

    expect(array_column($guides, 'title'))
        ->toBe(['Set up a relay or forger', 'Becoming a validator', 'Troubleshooting a node'])
        ->and($guides[0]['url'])
        ->toBe('https://docs.mainsailhq.com/mainsail/installation/using-the-install-script');
});

it('should take one guide address from the deployment and keep its title', function () {
    $_SERVER['ARK_DOCS_VALIDATOR_URL'] = 'https://docs.example.com/become-a-validator';
    $guides = networkConfig()['ark']['node_guides'];
    unset($_SERVER['ARK_DOCS_VALIDATOR_URL']);

    expect($guides[1])->toBe([
        'title' => 'Becoming a validator',
        'url' => 'https://docs.example.com/become-a-validator',
    ]);
});
