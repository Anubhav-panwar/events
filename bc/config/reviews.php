<?php

return [
    // Enable only after the attendance and timezone policies are approved.
    'post_event_policy' => env('REVIEWS_POST_EVENT_POLICY', false),
    'event_timezone' => env('REVIEWS_EVENT_TIMEZONE'),
    'require_check_in' => env('REVIEWS_REQUIRE_CHECK_IN', true),
];
