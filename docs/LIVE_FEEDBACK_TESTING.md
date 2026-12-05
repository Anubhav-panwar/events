# Huddle Events live acceptance checklist

Use an approved test organiser and test attendee accounts on the deployed site. Use free test tickets for this review flow. If the site has no designated test records, run the same sequence on staging before creating any public test feedback.

Record the deployment version, tester, date, browser and screen width. For each row record Pass, Fail or Blocked, the observed result, and a screenshot or page URL. The updated event-review migration must be present on the deployment under test.

| ID | What to do | Pass condition |
| --- | --- | --- |
| 01 | Open a future event as a guest, a signed-in shopper and a ticket purchaser. Scroll to Ratings & Reviews. | Published reviews or the empty state are visible. Each visitor has no feedback form or mandatory prompt before the event ends. |
| 02 | Check in a test attendee, then open Explore Events before the event ends. Reopen it after the confirmed end time in the configured event timezone. | Browsing works before the end. After the end, the first visit to Explore Events opens the feedback screen. |
| 03 | With feedback still pending, open another event directly. Reload the feedback screen. Submit with either rating missing. | The attendee returns to feedback. Both ratings are required. Validation keeps the attendee on that screen. |
| 04 | Reopen a filtered Explore Events URL. Submit both ratings and leave comments blank. Open Explore Events again. | The attendee returns to their original filtered search. The completed event's prompt does not repeat. |
| 05 | Repeat with a non-buyer, an unchecked-in buyer under the default policy, a buyer with a refunded ticket, and the event organiser. | These accounts can browse without a mandatory prompt and cannot submit event feedback for that event. |
| 06 | View the feedback questions and its published result. | The screen asks separately about the event overall and how it was organised and run. Published feedback includes the organisation rating. |
| 07 | Open an event detail page at laptop width and scroll past the organiser and booking summary. Repeat on a phone. | Reviews appear near the bottom of event details. Gallery, venue, calendar, sharing and reviews span the content area below the upper summary. The booking column ends with that summary. On mobile the content stacks without horizontal overflow. |
| 08 | Start with an organiser with no organisation feedback. Submit organisation scores of 5 and 3 on two published events by that organiser. Give both events an overall rating of 2. Open either event and the public organiser profile as a guest. | No score appears before the first response. Both pages then show 4.0 / 5 and 2 responses. Overall event ratings and separate profile reviews do not affect the organisation score. |
| 09 | Edit the second organisation score from 3 to 1. Reload the event and profile. Compare another organiser. | Both pages show 3.0 / 5 with 2 responses. The other organiser's score is unaffected. |
| 10 | With an eligible attendee, add a separate review on the organiser profile, then edit it. Check the profile review count and event-organisation score. | The existing profile review updates without a duplicate. The event-organisation score stays at 3.0 / 5 with 2 responses. |
| 11 | Check an organiser with only historical event reviews that have an overall rating. Then check a profile with only organisation feedback. | Historical reviews remain visible. An organisation score appears only after an organisation rating is available. Profile-review copy clearly identifies which review count it describes. |
| 12 | Give one attendee two completed events with feedback pending. Start from a filtered results page. | The two forms appear one at a time, then the attendee returns to the filtered results. |

## Verification recorded before delivery

- Source review traced browsing restrictions, eligibility, submission and scoring to the Laravel routes, controller, models and Blade views.
- The two changed PHP classes passed syntax checks. The event page, organiser profile and shared score component compiled with Blade.
- The URL shown in the client’s screenshots timed out from this workspace. The source snapshot also lacks the full project bootstrap and original database migrations. The deployed checks above remain open.
