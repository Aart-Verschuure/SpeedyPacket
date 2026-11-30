<?php

namespace Tests\Feature;

use App\Models\package;
use App\Models\User;
use Database\Seeders\PriceRateSeeder;
use Database\Seeders\ProvinceSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([StatusSeeder::class, ProvinceSeeder::class, PriceRateSeeder::class]);

        $this->user = User::factory()->sender()->create();

        $this->actingAs($this->user)->post(route('packages.store'), [
            'receiver_name' => 'Jan de Vries',
            'delivery_street' => 'Kerkstraat',
            'delivery_house_number' => '12',
            'delivery_postal_code' => '1012 AB',
            'delivery_city' => 'Amsterdam',
            'desired_delivery_date' => now()->addDay()->format('Y-m-d'),
            'time_slot' => 'morning',
            'weight_kg' => 1,
            'length_cm' => 30,
            'width_cm' => 20,
            'height_cm' => 2,
        ]);

        $this->package = package::query()->firstOrFail();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('volgen'))->assertRedirect(route('login'));
    }

    public function test_a_package_is_shown_with_the_right_code_and_postcode(): void
    {
        $this->actingAs($this->user)
            ->get(route('volgen', ['code' => strtolower($this->package->tracking_code), 'postcode' => '1012ab', 'huisnummer' => '12']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('volgen')
                ->where('package.tracking_code', $this->package->tracking_code)
                ->where('package.city', 'Amsterdam')
                ->where('package.status', 'Aangemeld'));
    }

    public function test_a_wrong_postcode_shows_nothing(): void
    {
        $this->actingAs($this->user)
            ->get(route('volgen', ['code' => $this->package->tracking_code, 'postcode' => '9999 ZZ', 'huisnummer' => '12']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('searched', true)
                ->where('package', null));
    }

    public function test_an_unknown_code_shows_nothing(): void
    {
        $this->actingAs($this->user)
            ->get(route('volgen', ['code' => 'SP000000000000', 'postcode' => '1012 AB', 'huisnummer' => '12']))
            ->assertInertia(fn (Assert $page) => $page->where('package', null));
    }

    public function test_the_postcode_is_required(): void
    {
        $this->actingAs($this->user)
            ->get(route('volgen', ['code' => $this->package->tracking_code, 'huisnummer' => '12']))
            ->assertSessionHasErrors('postcode');
    }

    public function test_tracking_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->user)->get(route('volgen', ['code' => 'SP1', 'postcode' => '1012 AB']));
        }

        $this->actingAs($this->user)
            ->get(route('volgen', ['code' => 'SP1', 'postcode' => '1012 AB']))
            ->assertTooManyRequests();
    }
}
