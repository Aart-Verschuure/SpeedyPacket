<?php

namespace Tests\Feature;

use App\Models\distribution_center;
use App\Models\package;
use App\Models\role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DistributionCenterStaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesPackages;
use Tests\TestCase;

/**
 * Accountbeheer door de systeembeheerder.
 */
class AdminTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_the_admin_sees_all_users(): void
    {
        User::factory()->receiver()->create();
        User::factory()->courier()->create();

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertInertia(fn (Assert $page) => $page->component('admin/users/index')->has('users.data', 3));

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['rol' => role::COURIER]))
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
    }

    public function test_the_admin_assigns_a_role_and_distribution_center(): void
    {
        $user = User::factory()->receiver()->create(['username' => 'nieuwemedewerker']);
        $center = distribution_center::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $user), ['role' => role::WAREHOUSE, 'distribution_center_id' => $center->id])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame(role::WAREHOUSE, $user->roleName());
        $this->assertSame($center->id, $user->distribution_center_id);
        // De inlognaam is niet veranderd.
        $this->assertSame('nieuwemedewerker', $user->username);
    }

    public function test_other_roles_cannot_manage_accounts(): void
    {
        $user = User::factory()->coordinator()->create();

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->put(route('admin.users.update', $user), ['role' => role::ADMIN])->assertForbidden();
    }

    public function test_the_admin_can_view_every_part_of_the_system(): void
    {
        foreach (['dc.tasks.index', 'courier.index', 'packages.index', 'orders.index'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }

        // Het distributiecentrum: door naar de pagina van een centrum.
        $this->actingAs($this->admin)->followingRedirects()->get(route('dc.index'))->assertOk();
    }

    public function test_the_test_data_can_be_seeded(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (array_keys(role::LABELS) as $name) {
            $this->assertTrue(User::query()->whereHas('role', fn ($q) => $q->where('name', $name))->exists(), "Geen testaccount voor {$name}");
        }

        $this->assertGreaterThanOrEqual(10, package::query()->count());

        // Elk distributiecentrum heeft minimaal één magazijnmedewerker.
        foreach (distribution_center::all() as $center) {
            foreach (distribution_center::REQUIRED_STAFF as $roleName) {
                $this->assertGreaterThan(0, $center->staffCount($roleName), "{$center->name} heeft geen {$roleName}");
            }
        }

        // Opnieuw draaien maakt geen dubbele accounts aan.
        $count = User::query()->count();
        $this->seed(DistributionCenterStaffSeeder::class);
        $this->assertSame($count, User::query()->count());
    }

    public function test_the_last_warehouse_employee_of_a_center_cannot_be_moved(): void
    {
        $center = distribution_center::query()->where('name', 'DC Middelburg')->firstOrFail();
        $other = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();
        User::query()->where('distribution_center_id', $center->id)->whereHas('role', fn ($q) => $q->where('name', role::WAREHOUSE))->delete();
        $employee = User::factory()->warehouse()->create(['distribution_center_id' => $center->id]);

        // Andere rol of ander centrum: niet toegestaan, hij is de enige.
        foreach ([['role' => role::COURIER, 'distribution_center_id' => $center->id], ['role' => role::WAREHOUSE, 'distribution_center_id' => $other->id]] as $data) {
            $this->actingAs($this->admin)
                ->put(route('admin.users.update', $employee), $data)
                ->assertSessionHasErrors('distribution_center_id');
        }

        $this->assertSame($center->id, $employee->refresh()->distribution_center_id);

        // Met een tweede magazijnmedewerker in Middelburg mag het wel.
        User::factory()->warehouse()->create(['distribution_center_id' => $center->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $employee), ['role' => role::WAREHOUSE, 'distribution_center_id' => $other->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($other->id, $employee->refresh()->distribution_center_id);
    }

    public function test_a_courier_can_always_be_moved_or_deleted(): void
    {
        // Elk centrum kan elke koerier kiezen, dus de enige koerier van een centrum mag gewoon weg.
        $center = distribution_center::query()->where('name', 'DC Middelburg')->firstOrFail();
        $other = distribution_center::query()->where('name', 'DC Utrecht')->firstOrFail();
        $courier = User::factory()->courier()->create(['distribution_center_id' => $center->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $courier), ['role' => role::COURIER, 'distribution_center_id' => $other->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($other->id, $courier->refresh()->distribution_center_id);

        $this->actingAs($courier)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($courier);
    }
}
