<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\distribution_center;
use App\Models\status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPackages;
use Tests\Support\AssertableView as Assert;
use Tests\TestCase;

/**
 * De beheerder kan accounts (de)activeren en de 2FA van een gebruiker resetten.
 */
class UserAccessTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_the_admin_can_sort_users_on_deactivated(): void
    {
        $active = User::factory()->receiver()->create(['name' => 'Anna Actief']);
        $inactive = User::factory()->receiver()->create(['name' => 'Zara Gedeactiveerd', 'deactivated_at' => now()]);

        // Standaard op naam: de actieve Anna staat voor de gedeactiveerde Zara.
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertView(fn (Assert $page) => $page
                ->where('users.data', fn ($rows) => collect($rows)->search(fn ($row) => $row['id'] === $active->id)
                    < collect($rows)->search(fn ($row) => $row['id'] === $inactive->id)));

        // Gedeactiveerd eerst: Zara staat bovenaan.
        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['sorteer' => 'gedeactiveerd']))
            ->assertView(fn (Assert $page) => $page
                ->where('filters.sorteer', 'gedeactiveerd')
                ->where('users.data.0.id', $inactive->id)
                ->where('users.data.0.active', false));

        // Actief eerst: Zara staat weer achteraan.
        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['sorteer' => 'actief']))
            ->assertView(fn (Assert $page) => $page
                ->where('users.data', fn ($rows) => collect($rows)->last()['id'] === $inactive->id));
    }

    public function test_the_admin_can_deactivate_and_activate_a_user(): void
    {
        $user = User::factory()->receiver()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $user))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->refresh()->deactivated_at);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertView(fn (Assert $page) => $page
                ->where('users.data', fn ($rows) => collect($rows)->firstWhere('id', $user->id)['active'] === false));

        $this->actingAs($this->admin)
            ->post(route('admin.users.activate', $user))
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->deactivated_at);
    }

    public function test_a_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->withoutTwoFactor()->create(['deactivated_at' => now()]);

        $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors(['username' => EnsureUserIsActive::MESSAGE]);

        $this->assertGuest();

        // Met een fout wachtwoord krijg je de gewone foutmelding, zodat niet te zien is dat het account bestaat.
        $this->post(route('login.store'), ['username' => $user->username, 'password' => 'fout'])
            ->assertSessionHasErrors('username');

        $this->assertNotSame(EnsureUserIsActive::MESSAGE, session('errors')->first('username'));
    }

    public function test_a_logged_in_user_is_logged_out_after_deactivation(): void
    {
        $user = User::factory()->receiver()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['deactivated_at' => now()])->save();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', EnsureUserIsActive::MESSAGE);

        $this->assertGuest();
    }

    public function test_the_admin_cannot_deactivate_himself(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $this->admin))
            ->assertSessionHasErrors('status');

        $this->assertTrue($this->admin->refresh()->isActive());
    }

    public function test_the_last_active_warehouse_employee_of_a_center_cannot_be_deactivated(): void
    {
        $center = distribution_center::query()->where('name', 'DC Middelburg')->firstOrFail();
        $employee = User::factory()->warehouse()->create(['distribution_center_id' => $center->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $employee))
            ->assertSessionHasErrors('status');

        $this->assertTrue($employee->refresh()->isActive());

        // Met een tweede medewerker mag het wel.
        User::factory()->warehouse()->create(['distribution_center_id' => $center->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $employee))
            ->assertSessionHasNoErrors();

        $this->assertFalse($employee->refresh()->isActive());
    }

    public function test_a_deactivated_courier_cannot_get_packages(): void
    {
        $center = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();
        $warehouse = User::factory()->warehouse()->create(['distribution_center_id' => $center->id]);
        $active = User::factory()->courier()->create();
        $inactive = User::factory()->courier()->create(['deactivated_at' => now()]);
        $package = $this->makePackage(User::factory()->sender()->create(), null, status::READY_AT_DISTRIBUTION_CENTER);

        $this->actingAs($warehouse)
            ->get(route('dc.packages.show', $package))
            ->assertView(fn (Assert $page) => $page
                ->has('couriers', 1)
                ->where('couriers.0.id', $active->id));

        $this->actingAs($warehouse)
            ->post(route('dc.packages.checkout', $package), ['courier_id' => $inactive->id])
            ->assertSessionHasErrors('courier_id');
    }

    public function test_the_admin_can_reset_two_factor(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->assertTrue($user->hasTwoFactorEnabled());

        $this->actingAs($this->admin)
            ->post(route('admin.users.reset-two-factor', $user))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);

        // Bij de volgende klik moet hij 2FA opnieuw instellen.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('security.edit'));
    }

    public function test_only_the_admin_can_manage_access(): void
    {
        $user = User::factory()->receiver()->create();
        $coordinator = User::factory()->coordinator()->create();

        foreach (['admin.users.deactivate', 'admin.users.activate', 'admin.users.reset-two-factor'] as $route) {
            $this->actingAs($coordinator)->post(route($route, $user))->assertForbidden();
        }
    }
}
