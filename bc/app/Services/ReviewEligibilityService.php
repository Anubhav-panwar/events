<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventReview;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorReview;
use Carbon\CarbonImmutable;
use DateTimeZone;

class ReviewEligibilityService
{
    /** Return a qualifying order only when the complete proposed policy is satisfied. */
    public function qualifyingOrder(?User $user, Event $event, bool $newEventReview = true): ?Order
    {
        if (!$user || $user->isBlocked() || $event->status !== 'published'
            || !$event->isDateConfirmed() || !$event->end_time
            || (int) $event->vendorProfile?->user_id === (int) $user->id) {
            return null;
        }

        $timezone = config('reviews.event_timezone');
        if (!is_string($timezone) || !in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return null;
        }

        try {
            $date = $event->event_date->format('Y-m-d');
            $start = CarbonImmutable::parse($date.' '.$event->start_time->format('H:i:s'), $timezone);
            $end = CarbonImmutable::parse($date.' '.$event->end_time->format('H:i:s'), $timezone);
            if ($end->lessThanOrEqualTo($start)) {
                $end = $end->addDay();
            }
            if (CarbonImmutable::now($timezone)->lessThan($end)) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        if ($newEventReview && EventReview::where('event_id', $event->id)->where('user_id', $user->id)->exists()) {
            return null;
        }

        $ticket = Ticket::query()->with('orderItem.order')
            ->whereNull('refunded_at')
            ->when(config('reviews.require_check_in'), fn ($query) => $query->whereNotNull('checked_in_at'))
            ->whereHas('orderItem', function ($query) use ($event, $user) {
                $query->whereHas('ticketType', fn ($type) => $type->where('event_id', $event->id))
                    ->whereHas('order', fn ($order) => $order->where('user_id', $user->id)
                        ->where('event_id', $event->id)->whereIn('status', ['paid', 'partially_refunded'])
                        ->whereNull('cancelled_at')->whereNull('refunded_at'));
            })->first();

        return $ticket?->orderItem?->order;
    }

    public function qualifyingVendorOrder(?User $user, VendorProfile $vendor): ?Order
    {
        if (!$user || (int) $vendor->user_id === (int) $user->id
            || VendorReview::where('vendor_profile_id', $vendor->id)->where('user_id', $user->id)->exists()) {
            return null;
        }
        $events = $vendor->events()->whereIn('id', Order::where('user_id', $user->id)->select('event_id'))->with('vendorProfile')->get();
        foreach ($events as $event) {
            if ($order = $this->qualifyingOrder($user, $event, false)) {
                return $order;
            }
        }
        return null;
    }
}
