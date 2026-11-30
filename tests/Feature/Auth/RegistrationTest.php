<?php

namespace Tests\Feature\Auth;

use App\Models\role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), $this->registrationData());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::query()->firstOrFail();
        $this->assertSame('jandevries', $user->username);
        $this->assertSame(role::RECEIVER, $user->roleName());
        $this->assertSame('3511 CE', $user->postalcode);
        $this->assertSame('0612345678', $user->phone_number);
    }

    public function test_a_sender_can_register(): void
    {
        $this->post(route('register.store'), $this->registrationData(['role' => role::SENDER]));

        $this->assertSame(role::SENDER, User::query()->firstOrFail()->roleName());
    }

    public function test_staff_roles_cannot_be_chosen_when_registering(): void
    {
        $this->post(route('register.store'), $this->registrationData(['role' => role::ADMIN]))
            ->assertSessionHasErrors('role');

        $this->assertGuest();
    }

    public function test_address_and_phone_number_are_required(): void
    {
        $this->post(route('register.store'), $this->registrationData([
            'street' => '',
            'postalcode' => '12345',
            'phone_number' => '',
        ]))->assertSessionHasErrors(['street', 'postalcode', 'phone_number']);
    }

    public function test_the_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'jandevries']);

        $this->post(route('register.store'), $this->registrationData())
            ->assertSessionHasErrors('username');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function registrationData(array $overrides = []): array
    {
        return [
            'role' => role::RECEIVER,
            'username' => 'JanDeVries',
            'name' => 'Jan de Vries',
            'email' => 'test@example.com',
            'phone_number' => '0612345678',
            'street' => 'Stationsweg',
            'house_number' => '4',
            'postalcode' => '3511ce',
            'city' => 'Utrecht',
            'password' => 'password',
            'password_confirmation' => 'password',
            ...$overrides,
        ];
    }
}
