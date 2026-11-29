# Deployment and rollback instructions

Do not deploy: Phase 2, review authorization and UAT are incomplete. Obtain client decisions D01–D07 and PM signoff after completing remaining work. Back up the production database and application files, validate provider configuration, and rehearse deployment and recovery in staging first.

No new application migration has been introduced in these changes. Do not run migrate:fresh or db:wipe. Any future schema changes require an additive migration and a separately tested rollback/data-preservation plan. Rolling back current code requires reverting only the reviewed application changes from a version-controlled release; preserve unrelated local edits and previously existing media and review data. Rebuild assets as part of the approved release.

Local checks: `php artisan test`, `node --test tests/Browser/map-picker.test.cjs`, `php artisan view:cache`, `php artisan route:list`, `npm run build`, `git diff --check`. Use a separate test database and fake external services. The isolated UAT database under storage/app is test-only and should not be used for production.

Phase 3 adds no migration. Before any future strict-policy enablement, inspect production review unique indexes, approve attendance and timezone rules, verify timezone coverage and run concurrency tests. Configuring the flag is not approval to deploy. Session scroll state is browser-only and contains no search credentials.
