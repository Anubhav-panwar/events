<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventReview;
use App\Models\EventMedia;
use App\Models\VendorReview;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchReturnNavigationTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create(['role' => 'vendor']);
        $vendor = VendorProfile::create(['user_id' => $user->id, 'business_name' => 'Test Organizer', 'slug' => 'test-organizer']);
        $this->event = Event::create([
            'vendor_profile_id' => $vendor->id, 'title' => 'Searchable Event', 'slug' => 'searchable-event',
            'event_date' => now()->addDays(5)->toDateString(), 'start_time' => '18:00',
            'status' => 'published', 'event_type' => 'free', 'latitude' => 0, 'longitude' => 0,
        ]);
    }

    public function test_search_cards_and_markers_preserve_search_query(): void
    {
        $response = $this->get('/search?submitted=1&q=Searchable&page=1');
        $response->assertOk()->assertSee('return_to=%2Fsearch%3Fsubmitted%3D1%26q%3DSearchable%26page%3D1', false);
        $response->assertSee('1 event found');
        $response->assertSee('link.textContent = p.title', false);
    }

    public function test_distance_filter_counts_a_location_at_zero_coordinates(): void
    {
        $pdo = \DB::connection()->getPdo();
        foreach (['acos', 'cos', 'sin', 'radians'] as $function) {
            $pdo->sqliteCreateFunction($function, $function === 'radians' ? 'deg2rad' : $function, 1);
        }
        $response = $this->get('/search?submitted=1&lat=0&lng=0&radius_km=25');
        $response->assertOk()->assertSee('1 event found')->assertSee('Searchable Event');
    }

    public function test_event_returns_to_search_and_rejects_external_paths(): void
    {
        $url = route('events.show', ['slug' => $this->event->slug, 'return_to' => '/search?submitted=1&q=music&page=2']);
        $this->get($url)->assertOk()->assertSee('href="'.route('search').'?submitted=1&amp;q=music&amp;page=2"', false)
            ->assertSee('Back to Results');

        foreach (['//evil.example/search?q=1', 'https://evil.example/search', '/search/../evil', 'javascript:/search'] as $badReturn) {
            $response = $this->get(route('events.show', ['slug' => $this->event->slug, 'return_to' => $badReturn]));
            $response->assertOk()->assertSee('href="'.route('search').'"', false)->assertSee('Explore Events');
        }
    }
    public function test_review_deletion_rejects_a_mismatched_slug(): void
    {
        $author = User::factory()->create();
        $eventReview = EventReview::create(['event_id' => $this->event->id, 'user_id' => $author->id, 'rating' => 4]);
        $vendorReview = VendorReview::create(['vendor_profile_id' => $this->event->vendor_profile_id, 'user_id' => $author->id, 'rating' => 4]);

        $this->actingAs($author)->delete(route('events.reviews.destroy', ['slug' => 'other-event', 'review' => $eventReview->id]))->assertNotFound();
        $this->actingAs($author)->delete(route('vendors.reviews.destroy', ['slug' => 'other-vendor', 'review' => $vendorReview->id]))->assertNotFound();
        $this->assertDatabaseHas('event_reviews', ['id' => $eventReview->id]);
        $this->assertDatabaseHas('vendor_reviews', ['id' => $vendorReview->id]);
    }

    public function test_gallery_preserves_all_media_and_hides_items_after_eight(): void
    {
        for ($index = 1; $index <= 10; $index++) {
            EventMedia::create(['event_id' => $this->event->id, 'path' => "photos/{$index}.jpg", 'type' => 'image']);
        }
        $response = $this->get(route('events.show', $this->event->slug));
        $response->assertOk()->assertSee('View All Media')->assertSee('photos/10.jpg');
        $this->assertSame(2, substr_count($response->getContent(), 'x-show="showAllMedia" style="display: none;"'));
        $this->assertDatabaseCount('event_media', 10);
    }

    public function test_event_organizer_card_uses_the_existing_review_average(): void
    {
        $user = User::factory()->create();
        VendorReview::create(['vendor_profile_id' => $this->event->vendor_profile_id, 'user_id' => $user->id, 'rating' => 3]);
        $this->get(route('events.show', $this->event->slug))->assertOk()->assertSee('3.0')->assertSee('1 review');
    }

}
