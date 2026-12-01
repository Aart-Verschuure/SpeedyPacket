<?php

namespace Tests\Feature\Auth;

use App\Models\role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class RoleTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        config(['fortify.two_factor_per_role' => true]);
    }

    /**
     * Stelt 2FA in via de echte Fortify-routes (inschakelen + bevestigen).
     */
    private function setUpTwoFactor(User $user): string
    {
        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('two-factor.enable'))
            ->assertSessionHasNoErrors();

        $secret = decrypt($user->refresh()->two_factor_secret);

        $this->post(route('two-factor.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertSessionHasNoErrors();

        return $secret;
    }

    public function test_confirming_two_factor_shares_it_with_the_same_role_only(): void
    {
        $courier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $otherCourier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $coordinator = User::factory()->withRole(role::COORDINATOR)->withoutTwoFactor()->create();

        $secret = $this->setUpTwoFactor($courier);

        $otherCourier->refresh();
        $this->assertTrue($otherCourier->hasTwoFactorEnabled());
        $this->assertSame($secret, decrypt($otherCourier->two_factor_secret));

        $this->assertFalse($coordinator->refresh()->hasTwoFactorEnabled());
    }

    public function test_new_account_gets_the_two_factor_of_its_role(): void
    {
        $courier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $secret = $this->setUpTwoFactor($courier);

        $newCourier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();

        $this->actingAs($newCourier)->get(route('courier.index'))->assertOk();
        $this->assertSame($secret, decrypt($newCourier->refresh()->two_factor_secret));
    }

    public function test_disabling_two_factor_removes_it_for_the_whole_role(): void
    {
        $courier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $otherCourier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $this->setUpTwoFactor($courier);

        $this->actingAs($courier)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('two-factor.disable'));

        $this->assertFalse($otherCourier->refresh()->hasTwoFactorEnabled());
    }

    public function test_nothing_is_shared_when_the_setting_is_off(): void
    {
        config(['fortify.two_factor_per_role' => false]);

        $courier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $otherCourier = User::factory()->withRole(role::COURIER)->withoutTwoFactor()->create();
        $this->setUpTwoFactor($courier);

        $this->assertFalse($otherCourier->refresh()->hasTwoFactorEnabled());
        $this->actingAs($otherCourier)->get(route('courier.index'))->assertRedirect(route('security.edit'));
    }
}
