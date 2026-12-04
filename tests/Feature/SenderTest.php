<?php

namespace Tests\Feature;

use App\Mail\TrackingCodeMail;
use App\Models\package;
use App\Models\status;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesPackages;
use Tests\TestCase;

/**
 * De verzender: bestellingen aanmelden, verzendlabel met QR-code, status
 * doorzetten en de prijstabel.
 */
class SenderTest extends TestCase
{
    use CreatesPackages, RefreshDatabase;

    private User $sender;

    private User $receiver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedReferenceData();
        $this->sender = User::factory()->sender()->create();
        $this->receiver = User::factory()->receiver()->create();
    }

    public function test_an_order_is_registered_with_weight_and_size(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::ORDERED);

        $this->actingAs($this->sender)
            ->post(route('packages.registration.store', $package), ['weight_kg' => 4, 'length_cm' => 50, 'width_cm' => 30, 'height_cm' => 20])
            ->assertRedirect(route('packages.show', $package));

        $package->refresh();
        $this->assertSame(status::REGISTERED, $package->step());
        $this->assertSame('6.95', $package->price);
    }

    public function test_a_too_heavy_package_cannot_be_registered(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::ORDERED);

        $this->actingAs($this->sender)
            ->post(route('packages.registration.store', $package), ['weight_kg' => 40, 'length_cm' => 50, 'width_cm' => 30, 'height_cm' => 20])
            ->assertSessionHasErrors('weight_kg');
    }

    public function test_a_sender_cannot_register_someone_elses_order(): void
    {
        $package = $this->makePackage(User::factory()->sender()->create(), $this->receiver, status::ORDERED);

        $this->actingAs($this->sender)
            ->post(route('packages.registration.store', $package), ['weight_kg' => 4, 'length_cm' => 50, 'width_cm' => 30, 'height_cm' => 20])
            ->assertForbidden();
    }

    public function test_the_sender_moves_the_package_up_to_the_courier_and_no_further(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::REGISTERED);

        foreach ([status::PACKING, status::SORTING_AT_SENDER, status::TO_DISTRIBUTION_CENTER] as $expected) {
            $this->actingAs($this->sender)->post(route('packages.advance', $package))->assertRedirect();
            $this->assertSame($expected, $package->refresh()->step());
        }

        // Daarna is het distributiecentrum aan de beurt.
        $this->actingAs($this->sender)->post(route('packages.advance', $package))->assertForbidden();
    }

    public function test_a_status_can_only_go_forward(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::PACKING);

        $this->expectException(DomainException::class);

        $package->advanceTo(status::REGISTERED);
    }

    public function test_skipped_steps_are_logged_so_the_track_and_trace_is_complete(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::ORDERED);

        $package->advanceTo(status::SORTING_AT_DISTRIBUTION_CENTER, $this->sender);

        $this->assertSame(status::SORTING_AT_DISTRIBUTION_CENTER + 1, $package->statusLogs()->count());
    }

    public function test_the_shipping_label_contains_a_qr_code(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver);

        $this->actingAs($this->sender)
            ->get(route('packages.label', $package))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee($package->tracking_code)
            ->assertSee('Utrecht');

        $this->assertStringContainsString($package->tracking_code, $package->qrPayload());
        $this->assertSame($package->tracking_code, package::trackingCodeFrom($package->qrPayload()));
    }

    public function test_the_packing_slip_can_be_downloaded_as_pdf(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver);

        $response = $this->actingAs($this->sender)->get(route('packages.packing-slip', $package));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());

        // Een andere verzender niet, en ook niet voordat het pakket is aangemeld.
        $this->actingAs(User::factory()->sender()->create())->get(route('packages.packing-slip', $package))->assertForbidden();
        $unregistered = $this->makePackage($this->sender, $this->receiver, status::ORDERED);
        $this->actingAs($this->sender)->get(route('packages.packing-slip', $unregistered))->assertForbidden();
    }

    public function test_the_packing_slip_shows_sender_receiver_and_contents(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver)->load(['order', 'sender']);

        $html = view('labels.packing-slip', [
            'package' => $package,
            'qr' => 'data:image/svg+xml;base64,',
            'timeSlot' => 'middag (12:00 – 17:00)',
            'days' => package::RETOUR_DAYS,
        ])->render();

        foreach (['PAKBON', $package->package_number, $package->tracking_code, $this->sender->name, $package->order->receiver_name, '3511 CE Utrecht', 'Boek', '3,50 kg', '40 × 30 × 20 cm', 'middag'] as $text) {
            $this->assertStringContainsString(e($text), $html, "Niet op de pakbon: {$text}");
        }
    }

    public function test_no_label_before_the_package_is_registered(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::ORDERED);

        $this->actingAs($this->sender)->get(route('packages.label', $package))->assertForbidden();
    }

    public function test_the_sender_sees_only_part_of_the_information(): void
    {
        $package = $this->makePackage($this->sender, $this->receiver, status::SORTING_AT_DISTRIBUTION_CENTER);

        $this->actingAs($this->sender)
            ->get(route('packages.show', $package))
            ->assertInertia(fn (Assert $page) => $page
                ->component('packages/show')
                ->missing('package.location')
                ->missing('package.receiver.email')
                ->missing('package.receiver.phone'));
    }

    public function test_a_tracking_mail_is_sent_when_the_sender_enters_an_email_address(): void
    {
        Mail::fake();

        $this->actingAs($this->sender)->post(route('packages.store'), [
            'receiver_name' => 'Jan de Vries',
            'receiver_email' => $this->receiver->email,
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

        $package = package::query()->with('order')->firstOrFail();

        // De ontvanger heeft een account, dus ziet hij het pakket ook bij zijn bestellingen.
        $this->assertSame($this->receiver->id, $package->order->user_id);
        Mail::assertSent(TrackingCodeMail::class, fn (TrackingCodeMail $mail) => $mail->hasTo($this->receiver->email));
    }

    public function test_the_price_table_is_shown(): void
    {
        $this->actingAs($this->sender)
            ->get(route('rates.index'))
            ->assertInertia(fn (Assert $page) => $page->component('rates')->has('rates', 4));
    }
}
