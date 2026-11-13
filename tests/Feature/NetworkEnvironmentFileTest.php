<?php

declare(strict_types=1);

/**
 * The `KEY=value` lines of the environment example file, keyed by name. Pass
 * `# ` as the prefix to read the commented network instead of the active one.
 *
 * @return array<string, string>
 */
function environmentValues(string $path, string $prefix = ''): array
{
    $values = [];

    foreach (explode("\n", file_get_contents($path)) as $line) {
        if (preg_match('/^'.preg_quote($prefix, '/').'(?<key>ARK_[A-Z_]+)=(?<value>.*)$/', trim($line), $match) === 1) {
            $values[$match['key']] = trim($match['value'], "'\"");
        }
    }

    return $values;
}

/**
 * The keys a deployment sets for itself rather than by choosing a network, so
 * they never appear in the commented block.
 */
const DEPLOYMENT_KEYS = ['ARK_WEBHOOK_DELEGATE_REGISTERED_TOKEN', 'ARK_WEBHOOK_DELEGATE_RESIGNED_TOKEN', 'ARK_WEBHOOK_ROUND_CREATED_TOKEN'];

it('should offer both networks under the same keys', function () {
    $ark = array_diff(array_keys(environmentValues(base_path('.env.example'))), DEPLOYMENT_KEYS);
    $mainsail = array_keys(environmentValues(base_path('.env.example'), '# '));

    expect(array_values(array_diff($ark, $mainsail)))->toBe([])
        ->and(array_values(array_diff($mainsail, $ark)))->toBe([]);
});

it('should select the Mainsail network profile', function () {
    expect(file_get_contents(base_path('.env.example')))
        ->toMatch('/^NETWORK_PROFILE=mainsail$/m');
});

it('should describe the Mainsail network as the active one', function () {
    $mainsail = environmentValues(base_path('.env.example'));

    expect($mainsail['ARK_API_URL'])->toBe('https://testnet.mainsailhq.com/api')
        ->and($mainsail['ARK_EXPLORER_URL'])->toBe('https://explorer-demo.mainsailhq.com')
        ->and($mainsail['ARK_VALIDATORS_ENDPOINT'])->toBe('validators')
        ->and($mainsail['ARK_ACTIVE_SET_SIZE'])->toBe('53')
        ->and($mainsail['ARK_CLAIM_MESSAGE_PREFIX'])->toBe('mainsail-claim');
});

it('should describe the ARK network as the commented one', function () {
    $ark = environmentValues(base_path('.env.example'), '# ');

    expect($ark['ARK_API_URL'])->toBe('https://api.ark.io/api')
        ->and($ark['ARK_EXPLORER_URL'])->toBe('https://live.arkscan.io')
        ->and($ark['ARK_VALIDATORS_ENDPOINT'])->toBe('delegates')
        ->and($ark['ARK_ACTIVE_SET_SIZE'])->toBe('51')
        ->and($ark['ARK_CLAIM_MESSAGE_PREFIX'])->toBe('ark-claim');
});
