<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostEventEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $attendee;
    private Event $event;
    private Ticket $ticket;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        config(['reviews.post_event_policy' => true, 'reviews.event_timezone' => 'UTC', 'reviews.require_check_in' => true]);
        $host = User::factory()->create(['role' => 'vendor']);
        $vendor = VendorProfile::create(['user_id' => $host->id, 'business_name' => 'Host', 'slug' => 'host']);
        $this->attendee = User::factory()->create();
        $this->event = Event::create(['vendor_profile_id' => $vendor->id, 'title' => 'Event', 'slug' => 'event', 'status' => 'published', 'event_type' => 'free', 'event_date' => now()->subDay()->toDateString(), 'start_time' => '10:00', 'end_time' => '12:00', 'is_date_confirmed' => true]);
        $type = TicketType::create(['event_id' => $this->event->id, 'name' => 'Free', 'price' => 0, 'quantity' => 10]);
        $this->order = Order::create(['user_id' => $this->attendee->id, 'event_id' => $this->event->id, 'vendor_profile_id' => $vendor->id, 'status' => 'paid', 'total' => 0]);
        $item = OrderItem::create(['order_id' => $this->order->id, 'ticket_type_id' => $type->id, 'quantity' => 1, 'unit_price' => 0]);
        $this->ticket = Ticket::create(['order_item_id' => $item->id, 'code' => 'TEST-TICKET', 'checked_in_at' => now()->subHours(2)]);
    }

    private function submit(User $user)
    {
        return $this->actingAs($user)->post(route('events.reviews.store', $this->event->slug), ['rating' => 4, 'review' => 'Good']);
    }

    public function test_future_in_progress_and_unknown_schedule_are_rejected(): void
    {
        $this->event->update(['event_date' => now()->addDay()->toDateString()]);
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->event->update(['event_date' => now()->toDateString(), 'start_time' => now()->subHour()->format('H:i'), 'end_time' => now()->addHour()->format('H:i')]);
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->event->update(['end_time' => null]);
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->assertDatabaseCount('event_reviews', 0);
    }

    public function test_checked_in_customer_can_review_once_after_completion(): void
    {
        $this->submit($this->attendee)->assertSessionHas('status');
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->assertDatabaseCount('event_reviews', 1);
    }

    public function test_refund_cancellation_ownership_and_checkin_are_enforced(): void
    {
        $this->ticket->update(['refunded_at' => now()]);
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->ticket->update(['refunded_at' => null, 'checked_in_at' => null]);
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->ticket->update(['checked_in_at' => now()]);
        $this->order->update(['status' => 'cancelled']);
        $this->submit($this->attendee)->assertSessionHas('error');
        $this->order->update(['status' => 'paid']);
        $this->submit(User::factory()->create())->assertSessionHas('error');
        $this->assertDatabaseCount('event_reviews', 0);
    }

    public function test_missing_timezone_and_self_review_fail_closed(): void
    {
        config(['reviews.event_timezone' => null]);
        $this->submit($this->attendee)->assertSessionHas('error');
        config(['reviews.event_timezone' => 'UTC']);
        $this->submit($this->event->vendorProfile->user)->assertSessionHas('error');
        $this->assertDatabaseCount('event_reviews', 0);
    }

    public function test_vendor_submission_uses_same_completion_and_ticket_policy(): void
    {
        $this->event->update(['event_date' => now()->addDay()->toDateString()]);
        $url = route('vendors.reviews.store', 'host');
        $this->actingAs($this->attendee)->post($url, ['rating' => 4])->assertSessionHas('error');
        $this->event->update(['event_date' => now()->subDay()->toDateString()]);
        $this->actingAs($this->attendee)->post($url, ['rating' => 4])->assertSessionHas('status');
        $this->actingAs($this->attendee)->post($url, ['rating' => 5])->assertSessionHas('error');
        $this->assertDatabaseCount('vendor_reviews', 1);
    }
    public function test_guest_cannot_submit_and_booking_mode_does_not_claim_checked_in_attendance(): void
    {
        $this->post(route('events.reviews.store', $this->event->slug), ['rating' => 4])->assertRedirect(route('login'));
        $this->ticket->update(['checked_in_at' => null]);
        config(['reviews.require_check_in' => false]);
        $this->submit($this->attendee)->assertSessionHas('status');
        $this->assertDatabaseHas('event_reviews', ['event_id' => $this->event->id, 'user_id' => $this->attendee->id, 'is_verified_attendee' => false]);
    }

}
