# Huddle Events · Changes, verification and acceptance

## Package scope

The supplied ZIP contained application classes, resources and routes. This delivery includes those source folders, two configuration files, a database migration and these documents. The project’s original `artisan`, Composer manifests and dependencies, bootstrap, public assets and prior migrations are required to run the complete app. Use the environment configuration from the existing deployment. The uploaded `.env` was excluded from the delivery.

## Changes made

| Area | Implementation |
| --- | --- |
| Search | Built on the supplied collapsed search bar and centered count. Restored editable place search, cleared stale coordinate filters when the place changes, and used a stored city/address match when place geocoding returns no coordinates. Preserved filtered and paginated return URLs. |
| Maps | Replaced Leaflet with MapLibre GL JS 5.6.2 and OpenFreeMap on public pages and in the optional map-picker fallback. Popup titles use DOM text. Places with saved coordinates get an embedded pin, including zero coordinates. Address-only listings have external map links. Maps degrade to readable UI when the SDK fails, and loading timeouts leave the event list and addresses available. External Google directions and configured Google geocoding/Places remain available. |
| Event layout and gallery | Widened the lower sections within the existing green, teal and slate theme. Kept ticket controls next to the desktop summary. Reduced the initial media grid to four entries, retained the 15-item combined limit, showed uncropped hero photos, and improved keyboard navigation, thumbnail scrolling, focus trapping and focus return in the viewer. |
| Sharing and tickets | Retained the supplied Copy Link emphasis and device-share wording. Preserved ticket categories, remaining-count display and checkout. Added organiser-facing description guidance. |
| Feedback | Added server-side post-event checks, an HTML browsing gate, required event and organisation ratings, optional comments and a return to the original browsing page. Guests, ineligible users and future events receive the public feedback list without a submission form. Direct submissions go through the same eligibility checks. |
| Scores | Added a nullable organisation score to event feedback. A published organiser score uses the mean of submitted organisation scores on published events, with the response count. Existing rows without an organisation score are omitted from that average. |

## Integration

1. Apply this ZIP over the matching Laravel project source. Review the changed files in Git and merge config keys if the complete project already provides either config file.
2. Set `REVIEWS_EVENT_TIMEZONE` to the IANA time zone used by stored event times. It defaults to the application time zone. This snapshot has no per-event time-zone field, so the review gate interprets every event in that configured time zone. Events without a confirmed end time cannot trigger reviews.
3. `REVIEWS_REQUIRE_CHECK_IN` defaults to true. Set it to false only if the business wants eligible ticket holders to review without a recorded check-in. Under that policy, new reviews do not show the verified-attendee badge.
4. `HUDDLE_MAP_STYLE` can point to a compatible hosted MapLibre style. The default is OpenFreeMap Positron. The browser needs access to the MapLibre CDN, the style host and the assets referenced by the style. Google Places and geocoding use the existing configuration when available.
5. On staging, run the existing project’s dependency installation and frontend build, then `php artisan migrate`, `php artisan optimize:clear`, `php artisan view:cache` and the existing test suite. Use a staging copy of the database to verify the existing columns and relations and exercise the acceptance checks below.

## Staging acceptance matrix

| ID | Steps | Expected |
| --- | --- | --- |
| S01 | Search for zero, one and several events at laptop and mobile widths. Use Clear, Edit Filters, date, audience, price, city and radius controls. Reopen a later results page. | Compact results bar, correct total and singular/plural, editable filters, clean reset and no blocked or overflowing controls. |
| S02 | Open an event card then a map pin from page two. Use Back to Results after each. Open the event directly in a new tab. | Filters and page are restored for result links. A direct link offers Explore Events. |
| M01 | Open Search, Venue Location and an organiser’s Location tab with valid coordinates, including a zero latitude or longitude. Toggle search map repeatedly and resize. Block the map SDK and style requests separately. | Styled map with attribution and working pins where available. Failure leaves the event list and address links accessible. |
| M02 | In the vendor editor, search an address, click and drag a pin, use device location, then save and reopen. Repeat with the Google key disabled. | Coordinates persist and the selected provider functions. |
| G01 | Open events with 0, 1, 4, 8 and 15 assets including a video. Use thumbnails, gallery disclosure, buttons, Tab, arrows and Escape on desktop and mobile. | Appropriate controls for each media count, visible selection, undistorted fullscreen photos, restored focus and a playable video. |
| G02 | Try creating or editing an event with more than 15 combined assets. Add a music description. | Upload rejected by the existing limit. The organiser’s description appears on the public event. |
| T01 | Test available, sold-out, capacity-limited and free ticket tiers. Complete free and Stripe test-mode bookings. | Expected per-tier availability and booking behaviour. |
| T02 | Test supported-device sharing, Copy Link including clipboard denial, all outbound share links and Google, Apple/iCal, Outlook and Yahoo calendar options. Repeat on a TBA event. | Correct links and user feedback. Calendar actions follow the existing eligibility rules. |
| R01 | Browse as a guest, signed-in non-buyer, organiser, blocked account and eligible ticket holder before event end. Attempt direct POST with ordinary signed-in accounts. | Public feedback is readable. Only eligible signed-in accounts can submit after the event. |
| R02 | After a confirmed event ends, return with a valid checked-in ticket. Submit with a missing rating, then submit both ratings. Repeat using two pending events. | The feedback screen appears, validation rejects missing ratings, and submission returns through the pending events to the original requested page. |
| R03 | Test unchecked-in, cancelled, fully refunded and partially refunded orders with valid and refunded tickets. Test a TBA date and an event with no end time. | Only the valid ticket and confirmed completed-event combinations qualify under the configured policy. |
| R04 | Submit and update feedback, retry the submission, then read the event and organiser profile anonymously. Test organisers with zero and multiple responses and legacy reviews. | One feedback row per attendee and event. The organiser score and count reflect only organisation ratings on published events. Existing reviews remain readable. |

## Executed here

- PHP syntax checks passed for 92 source, route, migration and configuration files.
- All 10 edited or added Blade views compiled with an isolated Laravel 12 Blade compiler and passed PHP token parsing.
- The full Laravel application, database suite, live checkout and staging acceptance matrix require the complete project. The original ZIP does not boot on its own.
- Headless Chromium passed browser fixture checks at 390 px and 1366 px using the search and detail scripts, Alpine and MapLibre. Checks covered Edit Filters focus, clearing stale coordinates when the place changes, a marker at latitude and longitude zero, literal popup title text, the return URL on the popup link, the missing-SDK map message, lightbox arrow and Escape keys, focus restoration and clipboard contents.
- The OpenFreeMap Positron style downloaded successfully from the workspace. A live style response was not observed during the Chromium check. The marker checks used a local style. Live tiles and the complete styled Laravel pages remain staging checks.
