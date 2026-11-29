# Remaining issues

- C01: Google replacement is not integrated. Existing picker and geocoding fallback remains. Approval, billing and restricted keys are unverified.
- C08: Proposed strict review eligibility is implemented but disabled by default. When disabled, existing endpoints still allow pre-event reviews. Per-event timezone, historical data policy, unique-index verification and concurrency coverage remain unresolved. This is a release blocker.
- C09/C10: Persistent gate, questionnaire, atomic persistence, uniqueness/concurrency and necessary schema do not exist.
- C12: Existing historical vendor review average is displayed consistently; verification and moderation treatment are undecided.
- C02–C07/C11: browser, keyboard, zoom, copy/native sharing, mixed media, responsive layout and actual map failure UAT remain unperformed. Session scroll restoration was added but has not been separately browser-tested.
- Computer-use exposed no browser surface; Python Playwright with local Edge nevertheless exercised basic search and return navigation at five viewports and captured screenshots. Comprehensive manual UAT, external services, sandbox checkout and client acceptance were not performed.
- D01–D07 remain proposals, not client approval. Do not enable policy restrictions or deploy without approval.
