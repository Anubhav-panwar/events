# Testing report

- `php artisan test`: 171 passed, 1049 assertions, isolated SQLite via phpunit.xml. The suite includes legacy behavior and does not establish C08–C10 compliance.
- `php artisan test tests/Feature/SearchReturnNavigationTest.php`: 6 passed, 34 assertions. SQLite test connection registers trig functions for the distance case.
- `node --test tests/Browser/map-picker.test.cjs`: 13 passed; these are JavaScript VM mocks, not browser tests.
- `php artisan optimize:clear`, `php artisan view:cache`, `php artisan route:list --json`: passed. Cache clear used testing environment with array cache.
- PHP lint for modified PHP files and `git diff --check`: passed; Git reported line-ending notices.
- `npm run build`: passed; Browserslist data warning. Generated build output was returned to its pre-build tracked state.
- A fresh isolated SQLite test database at storage/app/phase2-uat.sqlite was migrated and a local test server started; the computer-use runtime reported no browsers or apps. Server stopped. At the Phase 2 run no interactive browsing or screenshots occurred; see Phase 3 evidence below.
- The UAT workbook records automated evidence separately; every manual test remains blocked and no client acceptance has been marked passed.

## Phase 3 evidence

- Full Laravel suite after eligibility changes: 177 passed, 1072 assertions. Strict-policy feature tests: 6 passed, 23 assertions.
- Edge via Python Playwright: basic search submit, count, event card navigation and return passed at all five requested viewport sizes. External URLs blocked; this is not full UAT. Screenshots: screenshots/. Run `python tests/Browser/local_uat.py` only after starting the isolated seeded server on port 8097.
- Build passed with `npm run build -- --outDir storage/app/phase3-vite-build`, preserving pre-existing public build files.
- No live Google Maps, policy gate, feedback form, full gallery, keyboard, zoom or sandbox checkout verification.
