<?php

declare(strict_types=1);

use App\Networks\Network;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\File;
use Tests\Fixtures\FakeNetwork;

/**
 * Point the application at a temporary config directory that holds a settings
 * file for the given profile, so a test can pick a profile without adding one
 * to the repository.
 */
function fakeNetworkConfigPath(string $profile): string
{
    $directory = sys_get_temp_dir().'/lighthouse-networks-'.uniqid();

    mkdir($directory.'/networks', 0777, true);
    file_put_contents($directory.'/networks/'.$profile.'.php', "<?php\n\nreturn [];\n");

    return $directory;
}

/**
 * The profiles the application lists as available: every mapped profile that
 * also has a settings file on disk.
 *
 * @return list<string>
 */
function availableProfiles(): array
{
    return array_values(array_filter(
        array_keys(config()->array('networks.classes')),
        fn (string $name): bool => is_file(config_path("networks/{$name}.php")),
    ));
}

it('binds the network class the profile names', function () {
    $configPath = fakeNetworkConfigPath('fake');
    $this->app->useConfigPath($configPath);

    config()->set('networks.profile', 'fake');
    config()->set('networks.classes.fake', FakeNetwork::class);

    try {
        $this->app->register(AppServiceProvider::class, true);

        expect(app(Network::class))->toBeInstanceOf(FakeNetwork::class);
    } finally {
        File::deleteDirectory($configPath);
    }
});

it('rejects a mapped profile that has no settings file', function () {
    config()->set('networks.profile', 'fake');
    config()->set('networks.classes.fake', FakeNetwork::class);

    $available = implode(', ', availableProfiles());

    expect(fn () => $this->app->register(AppServiceProvider::class, true))
        ->toThrow(InvalidArgumentException::class, "Unknown network profile [fake]. Available profiles: {$available}.");
});

it('rejects an unknown profile and names the profiles it knows', function () {
    config()->set('networks.profile', 'unheard-of');

    $available = implode(', ', availableProfiles());

    expect(fn () => $this->app->register(AppServiceProvider::class, true))
        ->toThrow(InvalidArgumentException::class, "Unknown network profile [unheard-of]. Available profiles: {$available}.");
});

it('rejects a profile whose class does not implement the network contract', function () {
    $configPath = fakeNetworkConfigPath('fake');
    $this->app->useConfigPath($configPath);

    config()->set('networks.profile', 'fake');
    config()->set('networks.classes.fake', stdClass::class);

    try {
        expect(fn () => $this->app->register(AppServiceProvider::class, true))
            ->toThrow(InvalidArgumentException::class, 'must implement [App\Networks\Network]');
    } finally {
        File::deleteDirectory($configPath);
    }
});
