<?php

declare(strict_types=1);

use App\Data\MilestoneActivation;
use App\Enums\ReleaseType;
use App\Mail\ReleasePublished;
use App\Models\Delegate;
use App\Models\Release;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

function releasePublishedMail(ReleaseType $type = ReleaseType::NetworkUpgrade, ?MilestoneActivation $activation = null, bool $isUpdate = false): ReleasePublished
{
    return new ReleasePublished(
        new Release([
            'version' => '3.6.2',
            'title' => 'Block serialisation v3',
            'type' => $type,
            'github_url' => 'https://github.com/ArkEcosystem/core/releases/tag/3.6.2',
        ]),
        new Collection([new Delegate(['username' => 'nova_node'])]),
        $activation,
        'https://lighthouse.test/dashboard',
        $isUpdate,
    );
}

it('should send a plain text version alongside the html', function () {
    releasePublishedMail(activation: new MilestoneActivation(32_124_600, CarbonImmutable::parse('2026-09-13 18:00', 'UTC')))
        ->assertSeeInOrderInText([
            'Network upgrade: 3.6.2 - Block serialisation v3',
            'Activates: est. 13 Sep, 18:00 UTC',
            'Activation height: 32,124,600',
            'nova_node (Not confirmed)',
            'Review update: https://lighthouse.test/dashboard',
        ]);
});

it('should preview the activation in the inbox', function () {
    releasePublishedMail(activation: new MilestoneActivation(32_124_600, CarbonImmutable::parse('2026-09-13 18:00', 'UTC')))
        ->assertSeeInHtml('3.6.2 activates at height 32,124,600, est. 13 Sep, 18:00 UTC.');
});

it('should describe a regular release without an activation', function () {
    releasePublishedMail(ReleaseType::Regular)
        ->assertSeeInHtml('Regular release')
        ->assertSeeInHtml(ReleaseType::Regular->description())
        ->assertSeeInHtml('3.6.2 is available.')
        ->assertDontSeeInHtml('Activation height');
});

it('should inline styles for email clients that ignore stylesheets', function () {
    releasePublishedMail()->assertSeeInHtml('<a href="https://lighthouse.test/dashboard" target="_blank" class="button" style="', false);
});

it('should flag a resent release as updated', function () {
    releasePublishedMail(isUpdate: true)
        ->assertHasSubject('Updated: 3.6.2 - Block serialisation v3')
        ->assertSeeInHtml('The details of this release have changed since our last email.')
        ->assertSeeInText('The details of this release have changed since our last email.');
});

it('should not flag a first send as updated', function () {
    releasePublishedMail()
        ->assertHasSubject('3.6.2 - Block serialisation v3')
        ->assertDontSeeInHtml('The details of this release have changed');
});
