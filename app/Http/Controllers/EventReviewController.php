<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventReview;
use App\Services\ReviewEligibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventReviewController extends Controller
{
    public function feedback(Request $request, string $slug, ReviewEligibilityService $eligibility)
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        $this->authorize('view', $event);

        if (!$eligibility->qualifyingOrder($request->user(), $event)) {
            return $this->resumeBrowsing($request);
        }

        return view('events.feedback', compact('event'));
    }

    public function store(Request $request, string $slug, ReviewEligibilityService $eligibility)
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        $this->authorize('view', $event);

        $user = $request->user();
        abort_if($user->isBlocked(), 403);
        $order = $eligibility->qualifyingOrder($user, $event, false);

        if (!$order) {
            return back()->with('error', __('Feedback is available only after an eligible event has ended.'));
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'organisation_rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:1500'],
        ]);

        $saved = DB::transaction(function () use ($event, $user, $order, $validated, $eligibility) {
            // Serialize review submissions for the same event and check eligibility again.
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $order->newQuery()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $eligibleOrder = $eligibility->qualifyingOrder($user, $event->fresh(), false);
            if (!$eligibleOrder || !$eligibleOrder->is($order)) {
                return false;
            }

            EventReview::updateOrCreate(
                ['event_id' => $event->id, 'user_id' => $user->id],
                [
                    'order_id' => $order->id,
                    'rating' => $validated['rating'],
                    'organisation_rating' => $validated['organisation_rating'],
                    'review' => trim($validated['review'] ?? '') ?: null,
                    'is_verified_attendee' => (bool) config('reviews.require_check_in', true),
                ]
            );

            return true;
        });

        if (!$saved) {
            return back()->with('error', __('Your ticket no longer qualifies for feedback.'));
        }

        $message = __('Thank you! Your review has been published.');
        if ($request->session()->has('event_feedback_return') || $request->input('feedback_flow') === '1') {
            return $this->resumeBrowsing($request)->with('status', $message);
        }

        return redirect()->to(route('events.show', $event->slug).'#reviews-section')->with('status', $message);
    }

    public function destroy(Request $request, string $slug, EventReview $review)
    {
        abort_unless(Event::where('slug', $slug)->whereKey($review->event_id)->exists(), 404);
        $user = $request->user();
        abort_unless($review->user_id === $user->id || $user->isAdmin(), 403);

        $review->delete();

        return back()->with('status', __('Your review has been removed.'));
    }

    private function resumeBrowsing(Request $request)
    {
        $return = $request->session()->pull('event_feedback_return');
        $route = $return['route'] ?? null;
        if (!in_array($route, ['search', 'events.index', 'events.show'], true)) {
            return redirect()->route('search');
        }

        return redirect()->route($route, array_merge($return['query'], $return['parameters']));
    }
}
