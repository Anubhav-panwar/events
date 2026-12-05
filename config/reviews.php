<?php

return [
    'post_event_policy' => true,
    'require_check_in' => env('REVIEWS_REQUIRE_CHECK_IN', true),
    'event_timezone' => env('REVIEWS_EVENT_TIMEZONE', config('app.timezone', 'UTC')),
];
