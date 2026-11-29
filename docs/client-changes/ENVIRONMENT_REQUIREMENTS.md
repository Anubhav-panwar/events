# Environment requirements

The local repository reports PHP 8.3.28, Laravel 11.48 and Vite 7.3.1. The project's composer.json and package.json define supported versions and commands. Tests use an in-memory SQLite database; production database compatibility requires separate verification.

Current map configuration uses GOOGLE_MAPS_API_KEY with VITE_GOOGLE_MAPS_API_KEY / NEXT_PUBLIC_GOOGLE_MAPS_API_KEY fallbacks. Existing code shares configuration between server geocoding and browser use; separate server and browser keys have not been implemented. Do not put a server-only key into HTML. Google Maps JavaScript and applicable Places/Geocoding APIs, enabled billing, quotas, client website restrictions and server IP/API restrictions require owner review before integration.

Google guidance: https://developers.google.com/maps/api-security-best-practices ; https://developers.google.com/maps/documentation/geocoding/policies ; https://developers.google.com/maps/documentation/javascript/get-api-key . Storage and attribution rules require review for the actual account/region and data usage. No billing, key validity or provider restrictions were verified in this session.

Payment regression requires isolated test data and Stripe sandbox configuration; never use live cards or send real email in UAT. Phase 3 adds the optional policy variables below.

`REVIEWS_POST_EVENT_POLICY` defaults to false. `REVIEWS_EVENT_TIMEZONE` must be an approved IANA timezone for every covered event; absent/invalid timezone fails closed in strict mode. `REVIEWS_REQUIRE_CHECK_IN` defaults to true; false allows eligible unrefunded tickets without marking attendance verified. The project has no event-specific timezone field; a single global timezone cannot accurately cover events across multiple timezones. Do not enable in production until that limitation and policy are resolved.
