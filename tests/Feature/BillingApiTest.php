<?php

namespace Tests\Feature;

use App\Models\api_key;
use App\Models\status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPackages;
use Tests\TestCase;

/**
 * De beveiligde facturatie-API.
 */
class BillingApiTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
    }

    public function test_a_key_is_required(): void
    {
        $this->getJson(route('api.billing.packages'))->assertUnauthorized();
        $this->withToken('verkeerde-sleutel')->getJson(route('api.billing.packages'))->assertUnauthorized();
    }

    public function test_a_revoked_key_no_longer_works(): void
    {
        [$key, $plain] = api_key::generate('Facturatie');
        $key->forceFill(['revoked_at' => now()])->save();

        $this->withToken($plain)->getJson(route('api.billing.packages'))->assertUnauthorized();
    }

    public function test_delivered_packages_are_read_and_invoiced_only_once(): void
    {
        [, $plain] = api_key::generate('Facturatie');
        $sender = User::factory()->sender()->create();

        $delivered = $this->makePackage($sender, null, status::DELIVERED);
        $delivered->forceFill(['delivered_at' => now()])->save();
        $this->makePackage($sender, null, status::OUT_FOR_DELIVERY);

        $this->withToken($plain)
            ->getJson(route('api.billing.packages'))
            ->assertOk()
            ->assertJsonCount(1, 'pakketten')
            ->assertJsonPath('pakketten.0.trackingcode', $delivered->tracking_code)
            ->assertJsonPath('pakketten.0.prijs', '6.95');

        $this->assertNotNull($delivered->refresh()->invoiced_at);

        // Een tweede keer uitlezen geeft het pakket niet opnieuw.
        $this->withToken($plain)->getJson(route('api.billing.packages'))->assertJsonCount(0, 'pakketten');
    }

    public function test_a_returned_package_may_still_be_invoiced(): void
    {
        [, $plain] = api_key::generate('Facturatie');

        $package = $this->makePackage(User::factory()->sender()->create(), User::factory()->receiver()->create(), status::DELIVERED);
        $package->forceFill(['delivered_at' => now()])->save();
        $package->retour()->create(['requested_at' => now(), 'cost' => 6.95, 'is_paid' => true]);

        $this->withToken($plain)
            ->getJson(route('api.billing.packages'))
            ->assertJsonCount(1, 'pakketten')
            ->assertJsonCount(1, 'retouren')
            ->assertJsonPath('retouren.0.retourcode', 'RT-'.$package->tracking_code);
    }
}
