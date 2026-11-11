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

    expect(fn () => $this->app->register(AppServiceProvider::class, true))
        ->toThrow(InvalidArgumentException::class, 'Unknown network profile [fake]. Available profiles: core.');
});

it('rejects an unknown profile and names the profiles it knows', function () {
    config()->set('networks.profile', 'mainsail');

    expect(fn () => $this->app->register(AppServiceProvider::class, true))
        ->toThrow(InvalidArgumentException::class, 'Unknown network profile [mainsail]. Available profiles: core.');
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
