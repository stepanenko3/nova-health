<?php

namespace Stepanenko3\NovaHealth\Tests;

use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Health\Facades\Health;

class HealthApiTest extends TestCase
{
    private const API = '/nova-vendor/stepanenko3/nova-health';

    protected function setUp(): void
    {
        parent::setUp();

        CountingCheck::$runs = 0;
        Health::clearChecks();
        Health::checks([CountingCheck::new()]);
    }

    #[Test]
    public function the_first_visit_runs_the_checks_when_nothing_is_stored_yet(): void
    {
        config(['health.notifications.enabled' => true]);
        Notification::fake();

        $response = $this->getJson(self::API)->assertOk();

        $response->assertJsonPath('checkResults.0.name', 'Counting');
        $response->assertJsonPath('checkResults.0.status', 'failed');
        $response->assertJsonPath('checkResults.0.meta.runs', 1);
        $this->assertIsInt($response->json('finishedAt'));
        Notification::assertNothingSent();

        // Stored now: shown without running again.
        $this->getJson(self::API)->assertJsonPath('checkResults.0.meta.runs', 1);
        $this->assertSame(1, CountingCheck::$runs);
    }

    #[Test]
    public function fresh_runs_the_checks_again(): void
    {
        $this->getJson(self::API);
        $this->getJson(self::API . '?fresh=1')->assertJsonPath('checkResults.0.meta.runs', 2);
    }

    #[Test]
    public function no_checks_registered_returns_an_empty_list(): void
    {
        Health::clearChecks();

        $this->getJson(self::API)->assertOk()->assertJsonPath('checkResults', []);
    }

    #[Test]
    public function can_see_protects_the_api(): void
    {
        $this->tool->canSee(fn () => false);

        $this->getJson(self::API)->assertForbidden();
        $this->assertSame(0, CountingCheck::$runs);
    }
}
