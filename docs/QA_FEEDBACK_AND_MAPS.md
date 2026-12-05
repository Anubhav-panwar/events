# Huddle verification and deployment

Environment: Windows, PHP 8.3.28, Laravel 11.48.0, local SQLite test database. The historical migrations and user factory were restored only into a temporary test worktree. No production records were changed. No browser surface, staging credentials, or server access were available. HTTPS requests to the live site, MapLibre CDN, and OpenFreeMap style timed out from this environment.

## Live checks

| Check | Result | Observation |
| --- | --- | --- |
| Signed-in search and deployed migration status | BLOCKED | Could not reach the site or inspect the server/database. The reported error is consistent with the missing ticket column; its deployment history is unknown. |
| Production exception page and logs | BLOCKED | Effective deployed environment and cached configuration could not be inspected. |
| Search and venue maps, desktop and mobile | BLOCKED | No browser, console, network inspection, WebGL or mobile device. Cause remains unconfirmed; provider was not changed. |
| Live regression flows | BLOCKED | No live browser or isolated staging accounts; no production test reviews were created. |

## Local checks

| Check | Result | Observation |
| --- | --- | --- |
| Repair migration and partial refunds | PASS (local test) | Focused tests confirm the marker is added when absent, an existing marker is left intact, and legacy partial refunds block automatic repair. |
| Signed-in search, feedback and organiser scores | PASS (local HTTP test) | Six focused tests, 49 assertions: eligible users are prompted; unchecked, cancelled and fully refunded tickets do not prompt; a partially refunded order with a valid ticket does. Organisation scores update from 4.0 to 3.0 with two responses, independently of a vendor-profile review. Historical schema was restored only in the isolated test worktree. Browser verification remains blocked. |
| Local guest search | PASS | Isolated app responded HTTP 200 for `/search`. |
| Production debug guard | PASS (local test) | A simulated production exception produced HTTP 500 without its private message, and `artisan about` reported debug OFF even when the process supplied `APP_DEBUG=true`; deployed environment and logs remain unverified. |
| Blade compilation and frontend build | PASS | `php artisan view:cache` and `npm run build` completed locally. |
| Existing Laravel suite | FAIL | 178 failures and one pass: current repository omits historical schema migrations, so SQLite cannot create `event_reviews`. The test worktree restored those historical files for focused tests only. |
| Maps, pin interaction and directions | BLOCKED | External network requests timed out; no WebGL/browser inspection was possible. |
| Laptop/mobile layout, result counts and search return | BLOCKED | Browser interaction and responsive rendering not verified. |
| Gallery, upload limits, video and description save | BLOCKED | Browser workflows not exercised. |
| Sharing, calendars, device share and time zones | BLOCKED | Browser, device and external destinations not tested. |
| Availability, free booking and Stripe test checkout | BLOCKED | End-to-end checkout and Stripe test mode not exercised. |

## Deployment steps

Use the project's existing secure deployment environment and back up the database first. Verify the database's migration history and `tickets.refunded_at` before applying anything. If the column is absent, reconcile any `partially_refunded` orders with authoritative ticket-level refund records first; the repair intentionally refuses to invent which tickets were refunded. Do not edit migration history to bypass this check. If the deployment lacks the original migrations, restore and review the correct release's schema history separately before running a full `migrate`.

Set `APP_ENV=production` and `APP_DEBUG=false` in the server's private environment (not in Git). From the deployed project directory, after deploying and reviewing the changes:

```sh
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate:status
php artisan migrate --path=database/migrations/2026_12_05_000002_repair_ticket_refund_tracking.php --force
php artisan config:clear
php artisan config:cache
php artisan view:cache
php artisan about --only=environment
```

Confirm the final command shows production and debug OFF, and verify server logging permissions and a generic error response on staging. Reload long-running application workers according to the hosting setup. Browser-test both signed-in routes, eligibility, maps and the remaining acceptance points on staging before release. If additional migrations are pending, review them individually before running them; the targeted command above does not apply other pending migrations.
