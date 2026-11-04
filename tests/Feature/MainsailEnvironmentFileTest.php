<?php

declare(strict_types=1);

/**
 * The `KEY=value` lines of an environment example file, keyed by name.
 *
 * @return array<string, string>
 */
function environmentValues(string $path): array
{
    $values = [];

    foreach (explode("\n", file_get_contents($path)) as $line) {
        if (preg_match('/^(?<key>ARK_[A-Z_]+)=(?<value>.*)$/', trim($line), $match) === 1) {
            $values[$match['key']] = trim($match['value'], "'\"");
        }
    }

    return $values;
}

it('should set only the keys the core environment file also sets', function () {
    $core = environmentValues(base_path('.env.example'));
    $mainsail = environmentValues(base_path('.env.mainsail.example'));

    expect(array_diff(array_keys($mainsail), array_keys($core)))->toBe([]);
});

it('should describe the Mainsail network', function () {
    $mainsail = environmentValues(base_path('.env.mainsail.example'));

    expect($mainsail['ARK_API_URL'])->toBe('https://testnet.mainsailhq.com/api')
        ->and($mainsail['ARK_PEER_SOURCES'])->toBe('https://testnet.mainsailhq.com/api')
        ->and($mainsail['ARK_EXPLORER_URL'])->toBe('https://explorer-demo.mainsailhq.com')
        ->and($mainsail['ARK_VALIDATORS_ENDPOINT'])->toBe('validators')
        ->and($mainsail['ARK_ACTIVE_SET_SIZE'])->toBe('53')
        ->and($mainsail['ARK_CLAIM_MESSAGE_PREFIX'])->toBe('mainsail-claim');
});

it('should list the Mainsail guide links in a form the app reads', function () {
    $guides = json_decode(environmentValues(base_path('.env.mainsail.example'))['ARK_NODE_GUIDES'], true);

    expect($guides)->toHaveCount(4)
        ->and(array_column($guides, 'title'))->toBe([
            'Set up a relay or forger',
            'Configuring your node',
            'Network endpoints',
            'Troubleshooting a forked node',
        ])
        ->and(array_all($guides, fn (array $guide): bool => str_starts_with($guide['url'], 'https://docs.mainsailhq.com/')))
        ->toBeTrue();
});
