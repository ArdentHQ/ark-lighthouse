<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Skip a test that needs the crypto build of one network profile. A single
     * vendor directory carries one build, so the other profile's tests sit out.
     */
    protected function skipUnlessNetworkProfileIs(string $profile, ?string $message = null): void
    {
        if (config()->string('networks.profile') !== $profile) {
            $this->markTestSkipped($message ?? "This test needs the [{$profile}] network profile.");
        }
    }
}
