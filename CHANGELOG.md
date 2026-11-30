# Changelog

All notable changes to **DevXpert Lead Dashboard for Forminator & Contact Form 7** are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/); this project
follows the version in the plugin header / `readme.txt` `Stable tag`.

## [1.3.1] - Security and bug fixes

### Security
- **OTP guess limit.** `DXLEDA_OTP::verify_otp()` allowed unlimited guesses at a
  6-digit code through the public `dxleda_verify_otp` endpoint. The code is now
  burned after `GUESS_MAX` (5) wrong attempts, and codes are compared with
  `hash_equals()`.
- **Rate-limit bypass.** `get_client_ip()` trusted `CF-Connecting-IP`,
  `X-Forwarded-For` and `X-Real-IP` first; all are client-controlled, so rotating
  them defeated the per-IP send limit. It now uses `REMOTE_ADDR` by default.
  Proxied sites opt in with the new `dxleda_client_ip_headers` filter, e.g.
  `add_filter( 'dxleda_client_ip_headers', fn() => array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) );`
- **Error detail leak.** `dxleda_send_otp` no longer returns PHPMailer/SMTP error
  text to anonymous visitors; administrators still see it.

### Fixed
- `_load_textdomain_just_in_time` notice on WordPress 6.7+: `check_dependencies()`
  no longer builds translated labels on `plugins_loaded`, and the Sales Admin role
  is now created on `init`.
- `DXLEDA_Feedback::add_feedback()` returned the activity-log insert ID instead
  of the feedback row ID.
- Unknown feedback ratings now fall back to `neutral`.

### Changed
- Settings validation: leads per page clamped to 10-100, SMTP port range-checked,
  SMTP encryption allowlisted (`tls`, `ssl`, none).
- Custom-table names pass through `esc_sql()`; direct queries on the plugin's own
  tables carry justified `phpcs:ignore` comments. Plugin Check: no errors or warnings.
- Em dashes replaced with hyphens in the readmes and code.

## [1.3.0] — Delete a lead

### Added
- **Delete a lead** from the All Leads list. Each row gains a Delete button next
  to View, so a test submission made while setting a form up can be removed
  instead of sitting in the list and skewing the dashboard totals.
  - **Administrators only** (`manage_options`), matching the other destructive
    tools. The button is not rendered for Sales Admins and `ajax_delete_lead()`
    re-checks the capability, since hiding a control is not access control.
  - **The submission itself is deleted**, not just the plugin's tracking rows.
    The leads list is built from each source's entries table via
    `DXLEDA_Leads::entries_union()`, so removing only the plugin's rows would
    leave the lead on screen as "new" — the delete would appear to do nothing.
  - `DXLEDA_Leads::delete_lead()` dispatches per source: Forminator entries go
    through `Forminator_API::delete_entry()`, which also clears their meta and
    any uploaded files; CF7 entries go through the previously unused
    `DXLEDA_CF7::delete_entry()`. The CF7 branch deliberately does not resolve a
    form ID first — those entries live in the plugin's own tables, so it must
    keep working the way the tables do, and the ID is not needed to delete them.
  - The submission is removed first and the status / feedback / activity rows
    after. If the submission cannot be removed, the tracking data stays intact
    rather than being orphaned.
  - Nothing is written to the activity log for a deletion: the log is keyed by
    `(entry_id, source)` and is only ever read from that lead's own detail
    panel, which no longer exists once the lead is gone.

## [1.2.0] — Telegram alerts and a read-only REST API

### Added
- **Telegram new-lead alerts** (`class-dxleda-telegram.php`). Opt-in and off by
  default. Hooks the existing `dxleda_lead_captured` action, so both Forminator
  and CF7 are covered with no per-source code. Messages use Telegram's HTML
  parse mode rather than Markdown — MarkdownV2 requires escaping some eighteen
  characters and legacy Markdown breaks on a stray underscore in a submitted
  value, whereas HTML needs only `&`, `<` and `>` escaped.
  - The outbound request runs on a WP-Cron single event, so a visitor's form
    submission never blocks on an HTTP call to Telegram.
  - Messages are budgeted while being assembled to stay under Telegram's 4096
    character limit, with a 300 character cap per field. The budget is applied
    before assembly rather than by truncating the finished string, so a tag can
    never be severed and the dashboard link always survives.
  - The bot token is stored encrypted at rest via `DXLEDA_OTP::encrypt_secret()`
    and is constrained to Telegram's issued character set before being placed in
    the request path.
  - Forms are opted in by a `source|id` composite, because a form ID is only
    unique within its own source.
  - Delivery failures are written to the existing activity log as
    `telegram_failed`, carrying Telegram's own `description` ("chat not found",
    "Unauthorized"), so they surface in the lead's Activity panel.
  - A "Send test message" button in Settings verifies the token and chat ID,
    which is the one genuinely fiddly part of setup.
- **Read-only REST API** (`class-dxleda-rest.php`), namespace `dxleda/v1`:
  `GET /leads`, `GET /leads/{source}/{id}`, `GET /stats`. Every route reuses the
  existing query layer and is gated on `DXLEDA_Roles::CAP`; external clients
  authenticate with core application passwords. There is no write surface.
- `DXLEDA_Leads::humanize_fields()` — the lead-meta flattener, extracted from
  `DXLEDA_Notifications` so the email and Telegram bodies cannot drift apart. It
  returns a list of label/value pairs rather than a label-keyed map, because two
  distinct keys can humanize to the same label and keying by label would
  silently drop one.
- Tests for both new classes (`tests/test-telegram.php`, `tests/test-rest.php`),
  stubbing the network through the `pre_http_request` filter.

### Fixed
- **The Date From / Date To filters on the All Leads screen did nothing.** The
  JavaScript sent them and `DXLEDA_Leads::get_leads()` implemented them, but
  `ajax_get_leads()` never read them off `$_POST`. Dates are now validated to a
  real `Y-m-d` calendar date.
- REST argument constraints are enforced. Schema keywords such as `enum`,
  `minimum` and `maximum` are silently ignored on a hand-written `args` array
  unless `validate_callback` names `rest_validate_request_arg` — WordPress only
  wires that up automatically for args generated by
  `rest_get_endpoint_args_for_schema()`. Caught by the new tests.

### Changed
- The "Open in dashboard" link in an alert deep-links to the lead: the leads
  screen now reads `entry` and `source` from the query string on load and opens
  that lead's modal.
- `uninstall.php` removes the four new options and drops any queued alert events
  from the cron array.

## [1.1.0] — Contact Form 7 support

### Added
- **Contact Form 7 as a lead source.** CF7 does not persist submissions — it mails
  them and discards them — so the plugin now captures them itself via
  `wpcf7_submit` into `dxleda_cf7_entries` / `dxleda_cf7_entry_meta`
  (`class-fld-cf7.php`). Only submissions received after upgrading are captured;
  there is no history to import.
- **`DXLEDA_Sources`** (`class-fld-sources.php`) — a source registry describing
  each supported form plugin's tables, availability, and form list. Nothing
  outside it names a vendor's tables or API.
- **Source filter and source badges** in the leads list and dashboard, shown only
  when more than one form plugin is active.
- `dxleda_lead_captured` action — the shared entry point both sources fire, so
  notifications and auto-assignment work identically for either.
- Tests covering the ID-collision cases (`tests/test-sources.php`).

### Changed
- **A lead is now identified by `(entry_id, source)`, not `entry_id` alone.**
  Entry IDs are only unique within one form plugin, so Forminator entry #5 and
  CF7 entry #5 would otherwise have shared status, feedback, and activity. The
  `source` column was added to `dxleda_lead_status`, `dxleda_feedback`, and
  `dxleda_activity_log`, and the unique key on `dxleda_lead_status` became
  `(entry_id, source)`.
- `dxleda_lead_status.source` (the lead's marketing origin) was renamed to
  `lead_source` to free the name for the form plugin identifier. Existing values
  are migrated.
- Schema upgrades now run on load via `DXLEDA_Database::maybe_upgrade()`, since an
  in-place plugin update never re-runs the activation hook.
- **Forminator is no longer required.** Either Forminator or Contact Form 7 is
  enough. The `Requires Plugins: forminator` header was removed because WordPress
  cannot express an either/or dependency and it would block CF7-only installs.
- Plugin renamed to *DevXpert Lead Dashboard for Forminator & Contact Form 7*.
  The directory slug is unchanged.
- CSV export gained Source and Form Name columns.

### Notes
- Email verification (OTP) remains Forminator-only; the Settings form list is
  filtered accordingly rather than listing CF7 forms that would be ignored.

## [Unreleased] — WordPress.org submission prep

Prepared the plugin for the WordPress.org directory (submitted 2026-07-11, in review).

### Added
- **New-lead automation** — optional email notification and auto-assignment when a
  Forminator submission becomes a lead (`class-fld-notifications.php`).
- **Activity log panel** in the lead detail modal, backed by a `dxleda_get_activity`
  endpoint.
- **Database Tools** in Settings — Clear Activity Log and Reset All Statuses
  (admin-only, nonce-checked, with confirmations).
- Premium inline-SVG feedback rating icons (replacing emoji).
- Dev tooling: PHPUnit smoke tests, `phpcs.xml.dist`, `.pot` template, `.distignore`,
  GPL-2.0 `LICENSE`.

### Changed
- **Renamed** to *DevXpert Lead Dashboard for Forminator*
  (slug/text-domain `devxpert-lead-dashboard-for-forminator`) for directory
  naming/trademark compliance.
- **Prefixed all globals** with `dxleda_` / `DXLEDA_` — classes, constants, options,
  transients, AJAX actions, nonces, script/style handles, custom tables, role, and
  capability — to avoid collisions.
- Updated bundled **Chart.js 4.4.0 → 4.5.1**.
- Enqueued the Settings page script instead of inlining it.
- Performance: eliminated N+1 queries in the leads list (batched meta + feedback
  counts) and cached Forminator form names.

### Security
- Email **OTP scoped per form + email** — codes and verification tokens are bound to
  the specific form, so a code/token issued for one form cannot satisfy another.
- SMTP password **encrypted at rest** (AES-256-CBC, key derived from `wp_salt`).
- **CSV formula-injection** protection on export.
- Hardened throughout: all output escaped, all input sanitized + unslashed, nonces +
  capability checks on every AJAX action, status allowlist enforced in the data layer.

## [1.0.1]

- Added Email OTP spam prevention with a configurable SMTP backend.
- Added a per-form OTP toggle in Settings.
- Bug fixes.

## [1.0.0]

- Initial release: Lead Dashboard with stats and charts, All Leads list with
  filtering/search/pagination, lead detail modal (status, feedback, activity log),
  CSV export, the Sales Admin role, and user management from Settings.
