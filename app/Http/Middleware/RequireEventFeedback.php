<?php

namespace App\Http\Middleware;

use App\Services\ReviewEligibilityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireEventFeedback
{
    public function __construct(private ReviewEligibilityService $eligibility)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $event = $request->expectsJson() ? null : $this->eligibility->pendingEvent($request->user());
        if (!$event) {
            return $next($request);
        }

        $request->session()->put('event_feedback_return', [
            'route' => $request->route()->getName(),
            'query' => $request->query(),
            'parameters' => $request->route()->parameters(),
        ]);

        return redirect()->route('events.feedback', $event->slug);
    }
}
