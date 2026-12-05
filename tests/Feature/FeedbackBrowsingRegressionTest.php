<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventReview;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorReview;
use App\Providers\AppServiceProvider;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FeedbackBrowsingRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $attendee;
    private VendorProfile $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['reviews.event_timezone' => 'UTC', 'reviews.require_check_in' => true]);
        $host = User::factory()->create(['role' => 'vendor']);
        $this->vendor = VendorProfile::create(['user_id' => $host->id, 'business_name' => 'Test Organiser', 'slug' => 'test-organiser']);
        $this->attendee = User::factory()->create();
    }

    private function eventWithTickets(string $slug, int $quantity = 1): array
    {
        $event = Event::create(['vendor_profile_id' => $this->vendor->id, 'title' => $slug, 'slug' => $slug,
            'status' => 'published', 'event_date' => now('UTC')->subDays(2)->toDateString(),
            'start_time' => '10:00', 'end_time' => '12:00', 'is_date_confirmed' => true]);
        $type = TicketType::create(['event_id' => $event->id, 'name' => 'General', 'price' => 10, 'quantity' => 10, 'sold' => $quantity]);
        $order = Order::create(['user_id' => $this->attendee->id, 'vendor_profile_id' => $this->vendor->id,
            'event_id' => $event->id, 'status' => 'paid', 'total' => 10 * $quantity]);
        $item = OrderItem::create(['order_id' => $order->id, 'ticket_type_id' => $type->id, 'quantity' => $quantity, 'unit_price' => 10]);
        for ($i = 0; $i < $quantity; $i++) {
            Ticket::create(['order_item_id' => $item->id, 'code' => "$slug-$i", 'checked_in_at' => now()]);
        }
        return [$event, $order, $item];
    }

    public function test_signed_in_browsing_respects_ticket_refunds_and_pending_feedback(): void
    {
        [$event, $order, $item] = $this->eventWithTickets('refund-event', 2);
        $this->actingAs($this->attendee)->get('/search?city=Berlin')->assertRedirect(route('events.feedback', $event->slug));
        $this->get('/events')->assertRedirect(route('events.feedback', $event->slug));
        $this->get(route('events.show', $event->slug))->assertRedirect(route('events.feedback', $event->slug));
        app(CheckoutService::class)->refund($order, 10, [$item->id => 1]);
        $this->assertSame(1, $item->tickets()->whereNotNull('refunded_at')->count());
        $this->get('/search?city=Berlin')->assertRedirect(route('events.feedback', $event->slug));
        $this->post(route('events.reviews.store', $event->slug), ['rating' => 2])->assertSessionHasErrors('organisation_rating');
        $this->post(route('events.reviews.store', $event->slug), ['rating' => 2, 'organisation_rating' => 5])->assertRedirect(url('/search?city=Berlin'));
        $this->get('/search')->assertOk();
        $this->get('/events')->assertOk();
        $this->assertDatabaseCount('event_reviews', 1);
    }

    public function test_unchecked_cancelled_and_fully_refunded_tickets_do_not_gate_browsing(): void
    {
        [$event, $order, $item] = $this->eventWithTickets('ineligible-event');
        $ticket = $item->tickets()->firstOrFail();
        $ticket->update(['checked_in_at' => null]);
        $this->actingAs($this->attendee)->get('/search')->assertOk();
        $ticket->update(['checked_in_at' => now()]);
        $order->update(['cancelled_at' => now()]);
        $this->get('/events')->assertOk();
        $order->update(['cancelled_at' => null]);
        app(CheckoutService::class)->refund($order);
        $this->assertNotNull($ticket->fresh()->refunded_at);
        $this->get('/search')->assertOk();
        $this->post(route('events.reviews.store', $event->slug), ['rating' => 2, 'organisation_rating' => 5])->assertSessionHas('error');
        $this->assertDatabaseCount('event_reviews', 0);
    }

    public function test_organisation_score_uses_event_responses_and_updates_without_duplicates(): void
    {
        [$first] = $this->eventWithTickets('first-event');
        [$second] = $this->eventWithTickets('second-event');
        $this->get(route('events.show', $first->slug))->assertOk()->assertDontSee('Event organisation');
        $this->get(route('vendors.show', $this->vendor->slug))->assertOk()->assertDontSee('Event organisation');
        foreach ([[$first, 5], [$second, 3]] as [$event, $score]) {
            $this->actingAs($this->attendee)->post(route('events.reviews.store', $event->slug), ['rating' => 2, 'organisation_rating' => $score])->assertRedirect();
        }
        VendorReview::create(['vendor_profile_id' => $this->vendor->id, 'user_id' => $this->attendee->id, 'rating' => 1, 'review' => null]);
        auth()->logout();
        $this->get(route('events.show', $first->slug))->assertOk()->assertSee('4.0 / 5')->assertSee('(2 responses)');
        $this->get(route('vendors.show', $this->vendor->slug))->assertOk()->assertSee('4.0 / 5')->assertSee('(2 responses)');
        $this->actingAs($this->attendee)->post(route('events.reviews.store', $second->slug), ['rating' => 2, 'organisation_rating' => 1])->assertRedirect();
        $this->assertSame(2, EventReview::count());
        auth()->logout();
        $this->get(route('events.show', $first->slug))->assertOk()->assertSee('3.0 / 5')->assertSee('(2 responses)');
        $this->get(route('vendors.show', $this->vendor->slug))->assertOk()->assertSee('3.0 / 5')->assertSee('(2 responses)');
    }

    public function test_repair_adds_the_missing_refund_column(): void
    {
        Schema::table('tickets', fn ($table) => $table->dropIndex(['refunded_at']));
        Schema::table('tickets', fn ($table) => $table->dropColumn('refunded_at'));
        $migration = require database_path('migrations/2026_12_05_000002_repair_ticket_refund_tracking.php');
        $migration->up();
        $this->assertTrue(Schema::hasColumn('tickets', 'refunded_at'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('tickets', 'refunded_at'));
    }

    public function test_repair_refuses_to_guess_legacy_partial_refund_ticket_identities(): void
    {
        [, $order] = $this->eventWithTickets('legacy-partial');
        $order->update(['status' => 'partially_refunded']);
        Schema::table('tickets', fn ($table) => $table->dropIndex(['refunded_at']));
        Schema::table('tickets', fn ($table) => $table->dropColumn('refunded_at'));
        $migration = require database_path('migrations/2026_12_05_000002_repair_ticket_refund_tracking.php');
        try {
            $migration->up();
            $this->fail('A partial refund without ticket markers must be reconciled first.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Reconcile partially refunded orders', $exception->getMessage());
            $this->assertFalse(Schema::hasColumn('tickets', 'refunded_at'));
        }
    }

    public function test_production_errors_do_not_expose_exception_details_when_debug_is_misconfigured(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true]);
        (new AppServiceProvider($this->app))->boot();
        Route::get('/qa-exception', fn () => throw new \RuntimeException('private diagnostic detail'));
        $this->get('/qa-exception')->assertStatus(500)->assertDontSee('private diagnostic detail');
        $this->assertFalse(config('app.debug'));
    }
}
