# Client changes status — 29 November 2026

This is an interim report. The Phase 2 definition of done has not been met. Do not release these changes as complete.

| ID | Requirement and current implementation | Status and evidence | Remaining work / approval |
|---|---|---|---|
| C01 | Replace map provider consistently | Not implemented. Search still uses Leaflet/OSM; picker and geocoder retain fallback. Detail and vendor pages use Google embeds. | Implement proposed Google integration with separately restricted keys, no fallback when enabled; D01, billing, credentials and terms review. |
| C02 | Compact submitted search, Clear and Edit Filters | Partial; search Blade and SearchEventsRequest changed. | Actual browser/keyboard/responsive UAT and all filters remain unverified; D07. |
| C03 | Center total and handle singular/plural/zero | Partial; paginator total displayed. Automated zero-coordinate case passes. | Multi-page distance count on production DB and browser UAT. |
| C04 | Safe, readable marker titles | Partial; DOM textContent prevents HTML interpolation and preserves casing. | Live marker, visual typography and malicious-title browser test; C01. |
| C05 | Back to Results with safe fallback | Partial; search card and map URLs carry query; EventController only accepts local search path. Automated malicious URLs pass. | Basic browser return tested at five viewports. Session scroll restoration implemented but not separately asserted. |
| C06 | Eight preview media, View All, retain 15 combined limit | Implemented provisionally in events/show; automated ten-item rendering passes. No schema change or deletion. | Mixed video/lightbox, keyboard and responsive browser UAT; D02 approval. |
| C07 | Prominent copy, clear device share, accurate errors | Partial; events/show updated. | Test native sharing, clipboard rejection and fallback in real browsers. |
| C08 | Only qualified post-event reviews | Partial: proposed strict policy implemented behind a default-off flag and shared by event/vendor POST and rendering; legacy policy remains active while disabled. | D03 approval, reliable per-event timezone and wider scenarios; default-off legacy behavior remains a release blocker. |
| C09 | Server-backed mandatory feedback gate | Not implemented. | D03/D04, opt-in production flag, exemptions, persistence, concurrency and accessibility. |
| C10 | Atomic event and organiser questionnaire | Not implemented. | D05; additive schema and transaction design, historical review policy and tests. |
| C11 | Full-width lower content | Implemented provisionally: top details plus organiser/tickets, subsequent sections full width. | Responsive, zoom, keyboard and booking UAT; D07. |
| C12 | Consistent genuine organiser rating | Partial: fabricated profile fallback removed and event organiser card shows existing review average/count. | Both currently include existing historical reviews, whose verification policy is unapproved. D06; score update/moderation tests and browser UAT. |
| C13 | Full regression and UAT | Partial: 177 Laravel tests / 1072 assertions and 13 mocked map-picker tests pass; Vite build passes. | Manual cases, sandbox payment, external providers, all viewports and client signoff remain blocked/unrun. |

Modified application files: app/Http/Controllers/{EventController,EventReviewController,SearchController,VendorReviewController}.php; app/Http/Requests/SearchEventsRequest.php; resources/views/components/event-card.blade.php; resources/views/{events/show,search/index,vendors/show}.blade.php. Test: tests/Feature/SearchReturnNavigationTest.php. Pre-existing changes to resources/views/components/google-map-picker.blade.php and tests/Browser/map-picker.test.cjs were preserved. No application migration was added. Phase 3 adds three optional review-policy environment variables; see ENVIRONMENT_REQUIREMENTS.md. See TESTING_REPORT.md and REMAINING_ISSUES.md for details.

## Phase 3 update

The proposed review policy uses config/reviews.php and app/Services/ReviewEligibilityService.php. It requires a configured shared timezone and, by default, a checked-in unrefunded ticket on a paid or partially refunded order for a completed published event; missing schedule/timezone fails closed. With check-in disabled, it does not mark the event review as verified attendance. Event and organiser paths use the same policy when the flag is on. Existing installations may lack unique indexes because legacy migration branches do not always create them; verify schema and concurrency before enabling. The policy is disabled by default and existing behavior remains unsafe for post-event-only enforcement. C09/C10 and C01 remain unimplemented.

Basic search, count, event navigation and return were exercised at 1366x768, 1440x900, 1920x1080, 768x1024 and 390x844 with Edge/Playwright and an isolated SQLite database. Screenshots in screenshots/; external requests were blocked. Other browser and manual client acceptance tests remain outstanding.
