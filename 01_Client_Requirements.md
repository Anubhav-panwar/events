# Huddle Events — client feedback & change scope
**Source:** EVENTS PROJECT CHANGES.docx, PM-forwarded messages dated 28 November 2026, pages 1–9. **Code:** resources.zip (150 files under app/, resources/, routes/). Static review only; archive lacks composer.json, package.json, config/, database/, tests/, environment and installed dependencies. No live browser, database or API validation was performed. All priorities and proposed defaults below are recommendations, not client approvals.

## Confirmed changes and checks
| ID | Client request / source | Current code finding | Implementation / acceptance |
|---|---|---|---|
| C01 | Replace map service; report when done (p1); asks whether detail map is Google and why chosen (p3). | Search uses Leaflet 1.9.4 + OSM tiles; event and public vendor detail use Google embeds. Vendor event/profile picker uses Google JS/Places with Leaflet fallback; GeocodingService falls back to Nominatim. | Propose Google Maps as consistent alternative to Leaflet, subject to approval, key/billing and provider terms. Audit all map consumers; no silent Leaflet fallback after approved migration. Keep list usable without map. Do not claim old choice rationale without developer confirmation. |
| C02 | After Search Events, search box is too large; suggests shrinking it with Clear remaining (pp1–2). | search/index.blade.php always renders full hero and filters. | Initial search remains accessible; after submit collapse to compact summary with Clear prominent and small Edit Filters control (proposed). Preserve filters, validation and pagination. |
| C03 | Result count too small/left; make bigger, centered, highlighted (p2). | Uses text-sm, left-aligned in map toolbar. | Display actual paginator total, centered, prominent, correct singular/plural and zero state. Show above fold on common laptop sizes. |
| C04 | Map title text has inconsistent upper/lower case (p2). | Leaflet marker concatenates raw p.title into HTML; no title presentation normalization. | Consistent readable typography; preserve official names/acronyms; fix erroneous source casing if needed, use escaped DOM/text rendering, consistent date formatting. |
| C05 | Event needs an exit/back-to-results button (p2). | No explicit back-to-results control in event detail. | Back to Results returns to original filters/page and ideally scroll position; safe fallback to Explore Events for direct/shared entry. |
| C06 | Asks whether 5 or 8 photos are maximum; suggests 8 fill space (p3). Five photos and fullscreen/back work per client (p2). | EventStoreRequest::MAX_TOTAL_MEDIA=15; vendor create/edit hard-code 15; event detail gallery uses 4 columns at md and renders all media. | Answer actual combined photo/video cap is 15; distinguish display from upload. Propose first 8 tiles, responsive 4×2 desktop, View All for remaining, preserving existing media. Only change upload cap after approval. Preserve full-screen viewer and video playback. |
| C07 | Highlight Copy Link; asks meaning of Device Share (pp4–5). | Native navigator.share is shown when supported; copy uses Clipboard API with fallback; ShareController handles social links. | Rename native action to Share via device / Share… with clear description; prominent Copy Link, accurate success/failure feedback, copy/share fallback; test supported/unsupported browsers. |
| C08 | Prospective visitors must only read existing reviews; no review before event (pp4–5). | EventController/EventReviewController use booking/order/ticket checks but no completion check. Vendor review has similar order-only check. | Public read-only reviews; authenticated eligible attendee only after confirmed event completion. Enforce backend and UI consistently, reject invalid/refunded/cancelled and own-event reviews. |
| C09 | After event, when attendee returns, feedback popup must be completed before navigating events again (p4). | Existing inline review form, no return-time pending-review workflow found. | Implement server-backed pending review flow, reusable accessible modal/dedicated page; approved navigation scope only; clear gate after successful submission; handle multiple pending events and avoid loops. Attendance criterion and exceptions need approval. |
| C10 | Ask how event was organised/conducted so users can judge organiser (p4). | EventReview and VendorReview have separate overall rating and text fields; no combined post-event questionnaire found. | Add event experience + organiser quality rating to post-event form, save atomically and associate with eligible event/order; agree questions, aggregation and required fields. |
| C11 | Avoid blank right-hand area while scrolling; use full width or fixed right panel (pp4,6–8). | events/show.blade.php lg:grid-cols-3, left lg:col-span-2, organiser/tickets sidebar. | Recommended full-width lower content after organiser/ticket block; alternative sticky sidebar if approved. No overlap or empty reserved column at lower sections, responsive on mobile. Preserve booking controls. |
| C12 | Show organiser score on event's organiser card too (pp4,6,8–9). | Vendor public controller computes review average; vendors/show.blade.php displays hard-coded 4.9 when no reviews. | One real organiser score source for profile and event card; rating/count match, no fabricated 4.9, show No reviews yet if none. Clarify whether Trust Score is rating or distinct metric. |
| C13 | Verify all extra choices added by developer (pp3–5). | Search options, calendar links, social sharing, gallery, organiser/ticket controls exist. | Full regression on filters/sorts/location, calendar services, sharing, gallery, organiser profile, ticket categories/availability/booking; no unsupported claim of previous testing. |

## Questions the client asked — answers for PM
| ID | Question | Answer based on supplied code |
|---|---|---|
| Q01 | Which map is this? Is detail map Google Maps? Why choose it? | Search is Leaflet + OSM; detail and public vendor maps are Google embeds. The code also implements Google picker/geocoding with fallback. Original selection reason is not documented in this archive. |
| Q02 | Who enters cyberpunk/synthwave/music descriptions? | The vendor/organiser enters Description and Tags through vendor event create/edit; these are persisted by VendorEventController/EventService. Admin categories are a separate feature. No separate music-genre workflow evidenced. |
| Q03 | Is 5 or 8 maximum? | Current maximum is 15 combined photos and videos; 5 is the sample event's displayed count. 8 is the client's suggested layout, not an existing maximum. |
| Q04 | Have all the added choices been tested? | Not verified here. Static code exists; execute the provided UAT sheet and capture evidence before confirming to PM. |
| Q05 | What does Device Share mean? | Browser-native OS sharing sheet via navigator.share, depending on browser/device support. Copy Link is separate. |
| Q06 | Can visitors review, and can organiser quality be assessed? | Current booked users can review without an end-time check. Separate vendor ratings exist. Requested post-event-only questionnaire and mandatory return flow need implementation. |
| Q07 | Why blank space on right? | Three-column event grid reserves one column for organiser/tickets even when left content extends farther. Recommend full-width lower sections. |

## Decisions to confirm before policy-dependent implementation
| ID | Decision / proposed default (not approved) |
|---|---|
| D01 | Map: approve Google Maps JavaScript + existing Google embeds/geocoding or select another provider; confirm account, budget, attribution, credentials and whether all OSM/Nominatim usage must cease. Google is a proposal, no current pricing research or API verification performed. |
| D02 | Media: keep upload cap 15 and show up to 8 preview tiles, or change total cap to 8? Is cap combined photos/videos or photos only? Preserve old media regardless. |
| D03 | Eligibility: require checked-in ticket (recommended if scan coverage is reliable) or completed-event valid booking? Define no-shows, cancellations, refunds, free tickets, missing end time, event timezone, historical reviews and legacy events. |
| D04 | Gate: client wants mandatory submission before browsing events. Confirm exact routes, first return trigger, handling multiple pending items, exemptions/accessibility/support, logout and account access, whether skip/defer is ever allowed. Avoid blocking unrelated account/support/payment routes. |
| D05 | Questionnaire: propose 1–5 overall event rating and 1–5 organiser quality rating, optional text; confirm exact questions, required answers, moderation/edit/delete rules and whether users may rate same organiser across multiple events. |
| D06 | Trust Score: confirm real review average vs separate trust calculation; recommend verified organiser rating + count; no default fabricated score. Approve historical data treatment. |
| D07 | Layout: full-width lower sections (recommended) or sticky organiser/ticket sidebar? Compact search should retain Edit Filters in addition to Clear for usability. |

## Approved-looking items to preserve (not new requirements)
- Client said five pictures, full view and return are fine (p2). Preserve gallery/lightbox.
- Client liked the event details screen, including organiser and remaining ticket categories (p3). Preserve actual inventory and prices; verify them, do not redesign unnecessarily.
- Client said good to show this at the bottom (p4; adjacent review discussion, exact block ambiguous). Keep read-only reviews in lower section and existing useful bottom content until confirmed.
- Calendar/share options pictured on p5 and organiser score pictured on p9 are regression targets, not requests to add unrelated new features.

## Release order (recommended)
1. Baseline and approvals; safe UI improvements C02–C05, C07, C11.
2. Provider migration C01 and media decision C06; verify Google/location paths and gallery.
3. Backend eligibility, pending reviews, questionnaire, real score C08–C10/C12 (highest-risk, migration and tests required).
4. Full C13 regression; evidence, UAT signoff, deployment/rollback plan; PM informs client only after verified completion.
