<?php

namespace Tests\Feature;

use App\Mail\TrackingCodeMail;
use App\Models\package;
use App\Models\status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesPackages;
use Tests\TestCase;

/**
 * De ontvanger: bestellen, volgen, adres en datum wijzigen en retourneren.
 */
class ReceiverTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    private User $receiver;

    private User $sender;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
        $this->receiver = User::factory()->receiver()->create();
        $this->sender = User::factory()->sender()->create(['name' => 'De Groene Webwinkel']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderData(array $overrides = []): array
    {
        return [
            'sender_id' => $this->sender->id,
            'description' => 'Wollen trui',
            'receiver_name' => $this->receiver->name,
            'delivery_street' => 'Stationsweg',
            'delivery_house_number' => '4',
            'delivery_postal_code' => '3511CE',
            'delivery_city' => 'Utrecht',
            'desired_delivery_date' => now()->addDays(2)->format('Y-m-d'),
            'time_slot' => 'morning',
            ...$overrides,
        ];
    }

    public function test_a_receiver_can_order_and_gets_the_tracking_code_by_email(): void
    {
        Mail::fake();

        $this->actingAs($this->receiver)->post(route('orders.store'), $this->orderData());

        $package = package::query()->with(['order', 'status'])->firstOrFail();

        $this->assertSame($this->receiver->id, $package->order->user_id);
        $this->assertSame($this->sender->id, $package->sender_id);
        $this->assertSame(status::ORDERED, $package->step());
        // Gewicht en afmetingen vult de verzender later in.
        $this->assertNull($package->weight_kg);

        Mail::assertSent(TrackingCodeMail::class, fn (TrackingCodeMail $mail) => $mail->hasTo($this->receiver->email)
            && $mail->package->is($package));
    }

    public function test_the_order_form_is_prefilled_with_the_registration_address(): void
    {
        $this->actingAs($this->receiver)
            ->get(route('orders.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('orders/create')
                ->where('defaults.delivery_street', $this->receiver->street)
                ->has('senders', 1));
    }

    public function test_only_a_sender_can_be_chosen_as_shop(): void
    {
        $courier = User::factory()->courier()->create();

        $this->actingAs($this->receiver)
            ->post(route('orders.store'), $this->orderData(['sender_id' => $courier->id]))
            ->assertSessionHasErrors('sender_id');
    }

    public function test_a_failing_mail_server_does_not_break_the_order(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP niet bereikbaar'));

        $this->actingAs($this->receiver)
            ->post(route('orders.store'), $this->orderData())
            ->assertRedirect();

        $this->assertSame(1, package::query()->count());
    }

    public function test_a_receiver_only_sees_own_orders(): void
    {
        $own = $this->makePackage($this->sender, $this->receiver);
        $other = $this->makePackage($this->sender, User::factory()->receiver()->create());

        $this->actingAs($this->receiver)
            ->get(route('orders.index'))
            ->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.data.0.id', $own->id));

        $this->actingAs($this->receiver)->get(route('orders.show', $other))->assertForbidden();
    }

    public function test_address_and_date_can_be_changed_after_ordering(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::SORTING_AT_DISTRIBUTION_CENTER);

        $this->actingAs($this->receiver)
            ->put(route('orders.update', $package), $this->orderData([
                'delivery_street' => 'Herestraat',
                'delivery_house_number' => '44',
                'delivery_postal_code' => '9711 LJ',
                'delivery_city' => 'Groningen',
                'desired_delivery_date' => now()->addDays(5)->format('Y-m-d'),
            ]))
            ->assertRedirect(route('orders.show', $package));

        $package->refresh()->load(['order', 'province']);
        $this->assertSame('Herestraat', $package->order->delivery_street);
        $this->assertSame('Groningen', $package->province->name);
        $this->assertSame(now()->addDays(5)->format('Y-m-d'), $package->order->desired_delivery_date->format('Y-m-d'));
    }

    public function test_after_leaving_the_distribution_center_only_the_date_can_be_changed(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::TO_COLLECTION_POINT);

        $this->actingAs($this->receiver)
            ->put(route('orders.update', $package), $this->orderData(['delivery_street' => 'Andere straat']))
            ->assertSessionHasErrors('delivery_street');

        $this->actingAs($this->receiver)
            ->put(route('orders.update', $package), $this->orderData(['desired_delivery_date' => now()->addDays(6)->format('Y-m-d')]))
            ->assertSessionHasNoErrors();

        $this->assertSame(now()->addDays(6)->format('Y-m-d'), $package->order->refresh()->desired_delivery_date->format('Y-m-d'));
    }

    public function test_nothing_can_be_changed_when_the_courier_is_on_the_way(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::OUT_FOR_DELIVERY);

        $this->actingAs($this->receiver)->get(route('orders.edit', $package))->assertForbidden();
    }

    public function test_a_retour_can_be_requested_within_30_days_and_only_once(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::DELIVERED);

        $package->forceFill(['delivered_at' => now()->subDays(29)])->save();

        $this->actingAs($this->receiver)
            ->from(route('retours.index'))
            ->post(route('retours.store', $package))
            ->assertRedirect(route('retours.index'));

        $this->assertDatabaseHas('retours', ['package_id' => $package->id, 'cost' => 6.95, 'is_paid' => false]);

        $this->actingAs($this->receiver)->post(route('retours.store', $package))->assertForbidden();
    }

    public function test_a_retour_is_not_possible_after_30_days_or_before_delivery(): void
    {
        $notDelivered = $this->makePackage($this->sender, $this->receiver, status::OUT_FOR_DELIVERY);
        $this->actingAs($this->receiver)->post(route('retours.store', $notDelivered))->assertForbidden();

        $old = $this->makePackage($this->sender, $this->receiver, status::DELIVERED);
        $old->forceFill(['delivered_at' => now()->subDays(31)])->save();
        $this->actingAs($this->receiver)->post(route('retours.store', $old))->assertForbidden();
    }

    public function test_the_receiver_pays_the_retour_costs(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::DELIVERED);
        $package->forceFill(['delivered_at' => now()])->save();
        $package->retour()->create(['requested_at' => now(), 'cost' => 6.95, 'is_paid' => false]);

        $this->actingAs($this->receiver)->post(route('retours.pay', $package))->assertRedirect();

        $this->assertTrue($package->retour->refresh()->is_paid);
    }

    public function test_the_retour_slip_can_be_downloaded_as_pdf(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::DELIVERED);

        $response = $this->actingAs($this->receiver)->get(route('retours.slip', $package));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());

        // Iemand anders kan de retourbon niet downloaden.
        $this->actingAs(User::factory()->receiver()->create())->get(route('retours.slip', $package))->assertForbidden();
    }

    public function test_the_retour_page_only_lists_delivered_orders(): void
    {
        $this->makePackage($this->sender, $this->receiver, status::OUT_FOR_DELIVERY);
        $delivered = $this->makePackage($this->sender, $this->receiver, status::DELIVERED);
        $delivered->forceFill(['delivered_at' => now()])->save();

        $this->actingAs($this->receiver)
            ->get(route('retours.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('retours/index')
                ->has('packages', 1)
                ->where('packages.0.id', $delivered->id)
                ->where('packages.0.can_request', true));
    }

    public function test_a_sender_cannot_use_the_receiver_pages(): void
    {
        $this->actingAs($this->sender)->get(route('orders.index'))->assertForbidden();
        $this->actingAs($this->receiver)->get(route('packages.index'))->assertForbidden();
    }
}
