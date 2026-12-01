# Changelog

All notable changes to `madcoders/sylius-rma-plugin` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html), and commits follow
[Conventional Commits](https://www.conventionalcommits.org/) (see
[docs/adr-log/0009-conventional-commits.md](docs/adr-log/0009-conventional-commits.md)).

## [Unreleased]

## [2.0.0-rc.3] - 2026-12-01

Third release candidate of the Sylius 2 line: seasonal return deadline rules, carried up from
1.4.0-rc.3. Ships one Doctrine migration (`Version20261130000000`, the same version as on 1.4, so
it never runs twice). Upgrading: see [UPGRADE.md](UPGRADE.md#upgrade-from-1x-to-20).

### Added

- **Seasonal return deadlines** ([#99](https://github.com/mad-coders/sylius-rma-plugin/issues/99)),
  carried up from 1.4.0-rc.3: an admin can define rules under **Return Manager > Seasonal return
  deadlines** so that orders placed between two dates, in chosen channels, get a longer return
  window on chosen reasons, either as a total number of days since the first shipment (1-365) or
  as a fixed "return until" date. A rule never shortens a reason's deadline: the most generous
  deadline applies, and a per-order grace period extends it further. The admin order panel shows
  the resulting last return day (the last moment a return is accepted, as for grace periods) and
  names the rule that set it. A reason without a deadline is never offered, and a rule cannot
  list one. Rules can be loaded with the new
  `madcoders_rma_seasonal_return_deadline` fixture. **Run the new migration**
  (`Version20261130000000`): it creates `madcoders_rma_seasonal_return_deadline` and its channel and
  reason join tables. See [ADR 0017](docs/adr-log/0017-seasonal-return-deadlines.md).

## [2.0.0-rc.2] - 2026-11-30

Second release candidate of the Sylius 2 line: fixes to the admin grace period panel and stricter
dependency floors. No new Doctrine migration; no configuration or template changes for
integrators.

### Fixed

Grace period follow-ups from the 2.0.0-rc.1 review
([#92](https://github.com/mad-coders/sylius-rma-plugin/issues/92)); the same behaviour exists on
1.4.0-rc.1:

- **No grace periods on reasons without a deadline**: such a reason is never offered to customers
  whatever the extra days, so the admin panel no longer offers it for a grant (and the grant
  endpoint rejects it).
- **"Last return day" matches the deadline check**: returns are accepted until the whole days
  elapsed since shipment exceed the total, so the panel now shows the day that last moment falls
  on (one day later than before for most shipping times).
- **Reasons with the same name stay selectable**: the grant form appends the reason code to the
  label when two reasons share a name (they previously collapsed into one choice).
- **Grace periods on disabled reasons can be revoked**: the panel keeps listing a reason that has a
  grace period for the order after the reason was disabled.
- **Concurrent grants no longer fail with HTTP 500**: when two admins grant a grace period for the
  same order and reason at once, the second sees a "try again" message.

### Tests

- CI also runs PHPUnit on the declared minimum versions (`--prefer-lowest`, PHP 8.2 + Sylius 2.2).
  Behat has no such leg: at the lowest versions the test tooling itself breaks (API Platform 4.2.1
  vs Sylius 2.2 wiring, the oldest Behat/FriendsOfBehat skipping argument transformers). The two `@todo` scenarios already passed and are no longer tagged `@todo`. There are
  no `@javascript` scenarios, so CI has no JavaScript Behat job to add.
- `composer.json` now conflicts with `payum/core <1.7.3`: the lowest-dependency leg found that
  Payum 1.7.0-1.7.2 (pulled in by Sylius) fatals with `psr/log` 3 (`LoggerExtension::setLogger()`
  lacks the `void` return type). The conflict keeps shops off that combination as well.

## [2.0.0-rc.1] - 2026-11-29

First release candidate of the Sylius 2 line: the plugin runs on Sylius 2.2 (PHP 8.2+) and
Sylius 2.3 (PHP 8.3+), on Symfony 7.3+. It contains every 1.x fix and feature up to 1.3.1 and
1.4.0-rc.1, including the per-order return reason grace periods. Sylius 1.12 and 1.13 stay on
the 1.x line. Read the new "UPGRADE FROM 1.x TO 2.0" section in UPGRADE.md before upgrading.

Migrations: the 2.0 line has the same plugin migrations, with the same versions, as 1.4.0-rc.1.
Coming from an older 1.x release, `doctrine:migrations:migrate` also runs
`Version20260914000000` (return consent slug nullable, from 1.3.1) and/or
`Version20261007000000` (grace period tables, from 1.4.0-rc.1).

### Changed

- **Symfony 7.3+ is required**: the plugin's Twig extensions are registered through the
  `twig.attribute_extension` tag, which TwigBundle supports from 7.3. `composer.json` now declares
  a `conflict` with `symfony/twig-bundle <7.3`, so a Symfony 6.4 app gets a clear Composer error
  instead of "Unknown function" errors at runtime. Sylius 2.2 and 2.3 default to Symfony 7.4.
- **Smaller package**: a `.gitattributes` keeps tests, Behat features, CI and tooling files out of
  the Composer dist archive, and the `Tests\Madcoders\SyliusRmaPlugin\` namespace moved from
  `autoload` to `autoload-dev`, so it no longer lands in shops' autoloaders.
- **Upgrade guide and docs for 2.0**: UPGRADE.md gains "UPGRADE FROM 1.x TO 2.0" (workflow
  migration, template-event to Twig hook table, removed bridge events and templates, behaviour
  changes); README and AGENTS.md describe the Sylius 2 line. The 2.0-only ADRs are renumbered to
  0015 (Symfony Workflow) and 0016 (Twig hooks) so they no longer share numbers with the 1.x
  ADRs 0013 (Gotenberg) and 0014 (grace periods)
  ([#82](https://github.com/mad-coders/sylius-rma-plugin/issues/82)).
- **Sylius 2 line begins (2.0 branch)**: the plugin now targets `sylius/sylius ^2.2`
  (Symfony 7.3+, PHP ^8.2). The migration is tracked in
  [docs/upgrade-sylius-2/ROADMAP.md](docs/upgrade-sylius-2/ROADMAP.md); phases 1-8 are done,
  so the branch installs and the full CI pipeline (static analysis, PHPUnit, fixtures, Behat)
  runs ungated. Sylius 1.12 and 1.13 support continues on the 1.x branches.
- **The 1.3 and 1.4 lines are merged up through 1.3.1 and 1.4.0-rc.1**: every fix and feature released as
  1.3.0-rc.5 through 1.3.1 is now on the 2.0 line as well (see those sections below),
  including the return reason and return consent slug HTTP 500 fixes
  ([#66](https://github.com/mad-coders/sylius-rma-plugin/issues/66),
  [#69](https://github.com/mad-coders/sylius-rma-plugin/issues/69)). The 1.3.1 Composer
  advisory policy is not carried up: it covers the Sylius 1.12 dependency tree only, and the
  Sylius 2 tree needs no suppressions. The `dmore/chrome-mink-driver <2.11` cap is carried up. The
  Sylius 1.13 constraint widening from rc.7 does not apply here; its CI work does, and the
  `.github/actions/setup` composite action is now shared by both lines.
- **Return-form PDF rendering moved from wkhtmltopdf to Gotenberg**: `knplabs/knp-snappy-bundle`
  is removed (archived upstream, unpatched CVEs including SSRF/local-file-disclosure). PDF
  generation now POSTs the rendered HTML to a [Gotenberg](https://gotenberg.dev/) instance over
  HTTP (`symfony/http-client` + `symfony/mime`, no new client library dependency for consumers).
  New `gotenberg_url` config key / `GOTENBERG_URL` env var (default `http://127.0.0.1:3000`);
  `docker-compose.yml` gained a `gotenberg` service for local development. The
  `return_form_pdf_enabled` feature flag behaviour and PDF content/layout are unchanged. The
  return-form logo is inlined as a base64 `data:` URI rather than an absolute host filesystem
  path, since Gotenberg renders in its own container and cannot resolve (or is denied) that path.
  The Gotenberg request carries an explicit timeout/max-duration and the response is checked for
  a valid PDF header; failures raise
  `Madcoders\SyliusRmaPlugin\Services\Pdf\PdfGenerationException` rather than leaking Symfony
  HttpClient's exception types. See
  [ADR 0013](docs/adr-log/0013-gotenberg-pdf-generation.md). Carried up from the 1.3 line.
- `composer.json` now requires `twig/twig: ^3.21` explicitly. The Twig extensions on this line
  already declare their functions with `#[Twig\Attribute\AsTwigFunction]` (applied during the
  Sylius 2 / Twig 3 modernization) and are registered through the `twig.attribute_extension` tag,
  but the attribute itself only arrived in twig/twig 3.21.0, so the floor is now declared rather
  than relied on transitively. The 1.x branches wrap each class in a
  `Twig\Extension\AttributeExtension` service instead, because Symfony 6.4's twig-bridge has no
  such tag.

### Added

- **Per-order return reason grace periods** (carried up from 1.4.0-rc.1, see that section
  below): the "Return grace periods" panel on the admin order page lets an admin give one order
  extra days on one return reason, change or revoke them, with an audit history. On the 2.0 line
  the panel is a Tabler card hooked into `sylius_admin.order.show.content.sections#left` and
  rendered inline through the new `madcoders_rma_grace_period_panel()` Twig function (a
  `render(controller())` sub-request inside a Twig hook breaks the twig-hooks profiler in debug
  mode). Ships migration `Version20261007000000` with the same version as on 1.4, so shops
  upgrading from 1.4.0-rc.1 do not run it twice
  ([#76](https://github.com/mad-coders/sylius-rma-plugin/issues/76)).
- **Sylius 2.3 support**: CI now runs every job on PHP 8.2 + Sylius 2.2 and on PHP 8.3 + Sylius
  2.3. The `api-platform/{doctrine-orm,state,symfony}` dev constraints are widened to
  `~4.2.1 || ^4.3.17` (Sylius 2.3 needs API Platform 4.3+; the 4.3 route-warmup failure that led
  to the `~4.2.1` pin no longer reproduces on 4.4). The test application registers
  `KnpGaufretteBundle` only when it is installed (Sylius 2.3 removed it), and `behat.yml.dist` no
  longer imports Sylius' own Behat suites (2.3 ships them as `suites.php`; no plugin suite uses
  them) ([#81](https://github.com/mad-coders/sylius-rma-plugin/issues/81)).

### Fixed

- **PHP 8.4 deprecations**: `ReturnController::errorRedirect()` and
  `RmaProductViewExtension::findProductByVariantCode()` declared implicitly nullable parameters,
  which PHP 8.4 deprecates (and which broke two Behat scenarios there); both are now explicitly
  nullable ([#81](https://github.com/mad-coders/sylius-rma-plugin/issues/81)).
- **`composer audit` policy is honest again**: `composer.json` carried a
  `config.policy.advisories.ignore` block that is not part of Composer's schema and therefore
  never suppressed anything, alongside four advisory IDs inherited from the Sylius 1.12/1.13
  dependency tree that do not apply to Sylius 2.2. Both are removed; the Sylius 2 tree needs no
  suppressions at all ([#30](https://github.com/mad-coders/sylius-rma-plugin/issues/30)).

- **A return address is optional**: approving a return on a channel without a configured return
  address failed with HTTP 500 ("Address not defined for Selected channel"), even with the PDF
  disabled, because the confirmation e-mail always loaded the address. The e-mail is now sent
  without it (`returnAddress` is `null` in its context), and the return form PDF leaves the
  "return to" block out. `ReturnAddressConfigurator::findReturnAddressForReturnForm()` returns
  `null` for a missing address; `getReturnAddressForReturnForm()` keeps throwing for integrators
  who rely on it ([#85](https://github.com/mad-coders/sylius-rma-plugin/issues/85)).
- **Shop error messages no longer show raw translation keys**: four shop flashes (no access to
  an order or return, not logged in, return in an invalid state, expired session) were added
  untranslated and rendered as keys such as `madcoders_rma.ui.return.user_not_privileges_to_this_order`.
  They are now translated, and the three keys that had no translation at all exist in all 8
  locales ([#80](https://github.com/mad-coders/sylius-rma-plugin/issues/80)).

### Tests

- **The return-form PDF path is covered by Behat**: a `test_pdf` kernel environment and a `pdf`
  Behat profile run the PDF-enabled scenarios (success-page print link, account download, access
  to another customer's return, no-session access) with a recording PDF generator in place of
  Gotenberg, and the default profile covers the PDF-disabled behaviour. `make backend-test` creates
  the extra `madcoders_rma_test_pdf` database and `make behat` runs both profiles
  ([#80](https://github.com/mad-coders/sylius-rma-plugin/issues/80)).

### Security

- **Admin routes follow the configured admin path**: the plugin's admin routes are imported
  under `/%sylius_admin.path_name%` (Sylius' `SYLIUS_ADMIN_ROUTING_PATH_NAME`) instead of a
  fixed `/admin`, so they are always covered by the admin firewall and its access control. URLs
  are unchanged for shops on the default `admin` path
  ([#82](https://github.com/mad-coders/sylius-rma-plugin/issues/82)).
- Carried up from the 1.3 line (rc.4): the three return/withdrawal security fixes below
  ([#26](https://github.com/mad-coders/sylius-rma-plugin/issues/26),
  [#27](https://github.com/mad-coders/sylius-rma-plugin/issues/27),
  [#28](https://github.com/mad-coders/sylius-rma-plugin/issues/28)).

## [1.4.0-rc.3] - 2026-11-30

Third release candidate for the 1.4 line, adding seasonal return deadline rules. Ships one Doctrine
migration (`Version20261130000000`). Upgrading: see [UPGRADE.md](UPGRADE.md#upgrade-from-13x-to-140).

### Added

- **Seasonal return deadlines** ([#99](https://github.com/mad-coders/sylius-rma-plugin/issues/99)):
  an admin can define rules under **Return Manager > Seasonal return deadlines** so that orders
  placed between two dates, in chosen channels, get a longer return window on chosen reasons,
  either as a total number of days since the first shipment (1-365) or as a fixed "return until"
  date. A rule never shortens a reason's deadline: the most generous deadline applies, and a
  per-order grace period extends it further. The admin order panel shows the resulting last return
  day and names the rule that set it. Rules can be loaded with the new
  `madcoders_rma_seasonal_return_deadline` fixture. **Run the new migration**
  (`Version20261130000000`): it creates `madcoders_rma_seasonal_return_deadline` and its channel and
  reason join tables. See [ADR 0017](docs/adr-log/0017-seasonal-return-deadlines.md).

## [1.4.0-rc.2] - 2026-11-30

Second release candidate for the 1.4 line: one shop fix backported from 1.3. No migration, no
configuration change.

### Fixed

- **Shop error messages no longer show raw translation keys**: four shop flashes (no access to an
  order or return, not logged in, return in an invalid state, expired session) were added
  untranslated and rendered as keys such as
  `madcoders_rma.ui.return.user_not_privileges_to_this_order`. They are now translated, and the
  three keys that had no translation at all exist in all 8 locales. Backported from the 2.0 line
  ([#86](https://github.com/mad-coders/sylius-rma-plugin/issues/86)).

## [1.4.0-rc.1] - 2026-10-08

First release candidate for the 1.4 line, adding per-order grace periods for return reason
deadlines on top of 1.3.1. Ships one Doctrine migration (`Version20261007000000`). Upgrading from
1.3.x: see [UPGRADE.md](UPGRADE.md#upgrade-from-13x-to-140).

### Added

- **Per-order grace periods for return reason deadlines**
  ([#67](https://github.com/mad-coders/sylius-rma-plugin/issues/67)): an admin can give one order
  extra days (1-365, with an optional note) on a return reason from a new panel on the Sylius admin
  order page, change them, or revoke them. The extended reason is offered on the account and guest
  return forms and brings back the Return button until `deadlineToReturn + extra days` have passed
  since the first shipment; other orders and other reasons are unaffected, and a grace period never
  bypasses the shipment, order state, returnable quantity or enabled-reason rules. Every grant,
  change and revocation is audited (admin, time, previous and new days, note) on the same panel.
  **Run the new migration** (`Version20261007000000`): it creates
  `madcoders_rma_order_return_reason_grace_period` and
  `madcoders_rma_order_return_reason_grace_period_log`. Applications that replaced
  `ReturnDeadlineCheckerInterface` must implement the new `GraceAwareReturnDeadlineCheckerInterface`
  for grace periods to apply.

### Changed

- Repo-internal only: CI now also runs on pushes to the `1.3` and `1.4` release lines, so every
  merge into them is verified, not only the pull request.

## [1.3.1] - 2026-10-06

Patch release fixing two admin HTTP 500s on return reason and return consent slugs. Ships one
Doctrine migration (`Version20260914000000`).

### Fixed

- **Saving a return reason translation with an empty or duplicate slug no longer crashes the admin
  with an HTTP 500** ([#66](https://github.com/mad-coders/sylius-rma-plugin/issues/66)): only the
  default locale's slug was validated, so a translation filled in for another locale was saved
  with an empty slug, and the next empty (or any already used) slug in that locale hit the
  `(locale, slug)` unique index (`slug_uidx`) as an unhandled `UniqueConstraintViolationException`.
  Every translation that gets saved now requires a slug (a locale left completely empty is still
  optional and not saved), and a slug already used by another return reason in the same locale is
  reported on the slug field. New validator key `madcoders_rma.validator.slug.unique` in every
  shipped locale.
- **A second return consent without a slug no longer crashes the admin with an HTTP 500**
  ([#69](https://github.com/mad-coders/sylius-rma-plugin/issues/69)): an inline consent does not
  need a slug, but it was stored as an empty string, so the second one in a locale (or any consent
  reusing a slug) hit the `(locale, slug)` unique index (`slug_uidx`) on
  `madcoders_rma_order_return_consent_translation`. The `slug` column is now nullable and a missing
  slug is stored as `NULL`, which the index ignores, so any number of consents can leave it empty;
  a slug already used by another consent in the same locale is reported on the slug field.
  **Run the new migration** (`Version20260914000000`): it makes the column nullable and converts
  existing empty slugs to `NULL`. `OrderReturnConsentTranslation::getSlug()` (and
  `OrderReturnConsent::getSlug()`) now return `null` instead of `''` for a consent without a slug.

### Changed

- Repo-internal only (not consumer-facing, `config` is ignored for non-root packages): added
  `PKSA-w9tt-7782-78jx` (CVE-2026-102601, `league/flysystem <=3.35.2`) to `composer.json`'s
  `policy.advisories.ignore-id`. Composer blocks every affected Flysystem release, and the fixed
  ones (3.35.3+) conflict with the `guzzlehttp/guzzle ^6.5` that Sylius 1.12 requires, so the
  Sylius 1.12 CI leg could not install at all. The plugin does not use Flysystem; it comes in
  through Sylius. Applications on Sylius 1.12 face the same conflict and must make their own
  decision about this advisory. Sylius 1.13 (Guzzle 7) installs the fixed Flysystem.
- Repo-internal only (dev dependency): capped `dmore/chrome-mink-driver` at `<2.11`. 2.11.0 connects
  to Chrome when the driver is constructed, so the non-JavaScript Behat suite, which runs without
  Chrome, failed before running any scenario.

## [1.3.0] - 2026-09-25

First stable release of the 1.3 line. It contains everything shipped in `1.3.0-rc.1` through
`1.3.0-rc.8` (listed in detail in the release candidate sections below) and no further code
changes. Upgrading from 1.2.x: see [UPGRADE.md](UPGRADE.md#upgrade-from-12x-to-130).

### Highlights

- **Pre-shipment withdrawal** (EU right of withdrawal) with instant withdrawal of unpaid orders,
  admin-resolved withdrawal requests for paid orders and partial item selection (rc.1,
  [#7](https://github.com/mad-coders/sylius-rma-plugin/issues/7)).
- **Non-returnable products**, configurable refund bank details on the return form and a pluggable
  return-number format (rc.2).
- **Self-contained, branded, localized RMA e-mails** with overridable header/footer partials
  (rc.3, [#23](https://github.com/mad-coders/sylius-rma-plugin/issues/23)).
- **Security hardening of the return and withdrawal flows**: auth-code brute-force lockout and rate
  limiting, the return document sent only to the order's customer, and an authorized withdrawal
  success page (rc.4, [#26](https://github.com/mad-coders/sylius-rma-plugin/issues/26),
  [#27](https://github.com/mad-coders/sylius-rma-plugin/issues/27),
  [#28](https://github.com/mad-coders/sylius-rma-plugin/issues/28)).
- **Return consent field type** (external page or inline HTML) (rc.6,
  [#56](https://github.com/mad-coders/sylius-rma-plugin/issues/56)).
- **Sylius 1.13 support** (`sylius/sylius: >=1.12,<1.14`) and full translation parity across the
  eight shipped locales (rc.7, [#59](https://github.com/mad-coders/sylius-rma-plugin/issues/59)).
- **Return-form PDF rendered by Gotenberg** instead of wkhtmltopdf (rc.8,
  [#5](https://github.com/mad-coders/sylius-rma-plugin/issues/5)).
- Many admin and return-form bug fixes (rc.1, rc.5, rc.6).

### Upgrade notes

- **Four Doctrine migrations** ship in 1.3.0 (`Version20260612000000`, `Version20260615000000`,
  `Version20260621000000`, `Version20260723000000`); run `doctrine:migrations:migrate`. The first
  renames the stored `cancellation_request` return status to `withdrawal_request`.
- **Gotenberg is required to render the return-form PDF** (`return_form_pdf_enabled: true`), via
  `gotenberg_url` / `GOTENBERG_URL`; `knplabs/knp-snappy-bundle` is no longer a dependency (rc.8).
- **BC break:** the seven `Madcoders\SyliusRmaPlugin\Twig\*` extension classes no longer extend
  `Twig\Extension\AbstractExtension`, and `twig/twig: ^3.21` is now required (rc.8).
- **Behaviour change:** the withdrawal form collects refund bank details only when
  `MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION=true` (rc.5).
- The auth-code endpoints are rate limited by default (`MADCODERS_RMA_LIMIT_AUTH_ATTEMPTS`, backed
  by `cache.app`) and respond with HTTP 429 when the limit is exceeded (rc.4).
- The RMA e-mail templates were rewritten; re-check any application overrides of them (rc.3).

## [1.3.0-rc.8] - 2026-09-25

Eighth release candidate for the 1.3 line, replacing wkhtmltopdf with Gotenberg for the
return-form PDF on top of rc.7. Rendering the PDF now needs a reachable Gotenberg instance
(`GOTENBERG_URL`), and the Twig extension classes changed shape (BC break, see below). No
Doctrine migration ships in rc.8.

### Changed

- **Return-form PDF rendering moved from wkhtmltopdf to Gotenberg**: `knplabs/knp-snappy-bundle`
  is removed (archived upstream, unpatched CVEs including SSRF/local-file-disclosure). PDF
  generation now POSTs the rendered HTML to a [Gotenberg](https://gotenberg.dev/) instance over
  HTTP (`symfony/http-client` + `symfony/mime`, no new client library dependency for consumers).
  New `gotenberg_url` config key / `GOTENBERG_URL` env var (default `http://127.0.0.1:3000`);
  `docker-compose.yml` gained a `gotenberg` service for local development. The
  `return_form_pdf_enabled` feature flag behaviour and PDF content/layout are unchanged. The
  return-form logo is now inlined as a base64 `data:` URI instead of an absolute host filesystem
  path, since Gotenberg renders in its own container and cannot resolve (or is denied) that path.
  The Gotenberg request now carries an explicit timeout/max-duration and the response is checked
  for a valid PDF header; failures raise the new `Madcoders\SyliusRmaPlugin\Services\Pdf\PdfGenerationException`
  rather than leaking Symfony HttpClient's exception types. See
  [ADR 0013](docs/adr-log/0013-gotenberg-pdf-generation.md)
  ([#5](https://github.com/mad-coders/sylius-rma-plugin/issues/5)).
- **BC break: seven `Madcoders\SyliusRmaPlugin\Twig\*` extension classes no longer extend
  `Twig\Extension\AbstractExtension` or implement `getFunctions()`**; they are now plain services
  exposing their functions via the `#[Twig\Attribute\AsTwigFunction]` PHP attribute, wired through
  `Twig\Extension\AttributeExtension` (see `src/Resources/config/services/extension.xml`). All 12
  Twig function names are unchanged, and neither registration path sets `is_safe`, so escaping is
  unaffected. This is a BC break for anyone who directly extended, decorated, or type-hinted
  against `AbstractExtension`/`ExtensionInterface` for one of these classes. It also raises the
  plugin's effective `twig/twig` floor: `composer.json` now requires `twig/twig: ^3.21` explicitly,
  since `Twig\Attribute\AsTwigFunction` and `Twig\Extension\AttributeExtension` were both added in
  that release; an app with an existing lock on an older Twig, previously satisfying
  `sylius/sylius`'s transitive `^2.12 || ^3.3` floor, would otherwise fatal
  (`Class "Twig\Extension\AttributeExtension" not found`) building the `twig` service.
- Repo-internal only (not consumer-facing, `config` is ignored for non-root packages): replaced
  `composer.json`'s blanket `audit.block-insecure: false` with specific advisory IDs added to the
  existing `audit.ignore` list, covering `guzzlehttp/guzzle` 6.5.x and `guzzlehttp/psr7` 1.x
  (both required transitively by `sylius/sylius` on the 1.12 line, EOL upstream with no fixed
  release on that line, already an accepted risk per the pre-existing `audit.ignore` /
  `policy.advisories.ignore` entries). A future advisory in any other dependency now still stops
  CI, rather than resolving silently.

## [1.3.0-rc.7] - 2026-08-03

Seventh release candidate for the 1.3 line, adding Sylius 1.13 support and bringing every shipped
locale to full translation parity on top of rc.6.

### Added

- **Sylius 1.13 support**: widened the `sylius/sylius` constraint from `~1.12.0` to
  `>=1.12,<1.14`, so the plugin can now be installed against Sylius 1.13 as well as 1.12.
  Verified against a real `sylius/sylius v1.13.16` install: full suite green (105 PHPUnit
  tests, 60 Behat scenarios, ECS, PHPStan). The plugin still uses `winzou_state_machine`
  directly (unaffected by 1.13's state-machine changes) and none of the 1.13 deprecations
  (promotion/shipping rule validation groups, order repository query builder renames,
  `ProductOptionChoiceType`) touch code this plugin depends on. Added type parameters to six
  `@param` annotations (`OrderRepositoryInterface<OrderInterface>`,
  `ChannelRepositoryInterface<ChannelInterface>`,
  `ProductVariantRepositoryInterface<ProductVariantInterface>`) since 1.13 made these Sylius
  repository interfaces generic and PHPStan (`missingType.generics`, strict rules) now
  requires them specified.
- **CI runs against both supported Sylius lines**: every job (static analysis, PHPUnit,
  fixtures, Behat) now runs in a `sylius: [1.12, 1.13]` matrix, so the widened constraint is
  actually exercised on both ends instead of only on whatever the solver happens to pick. The
  per-job setup (PHP, Sylius pinning, Composer cache, install) moved into a reusable composite
  action, `.github/actions/setup`.

### Fixed

- **The plugin UI is no longer English-only in the other locales**: only the e-mail content (#23)
  and the return-reason admin screens (#54) existed outside English, so the seven non-English
  locales (pl, de, fr, it, es, sv, da) fell back to English across almost the entire customer
  return/withdrawal flow, the PDF, the order-return state labels and the admin RMA screens - 131 of
  180 message keys and 10 of 14 validator keys were missing per locale. Every catalogue is now at
  full parity with `en`, and a `TranslationParityTest` guards against future drift. The new
  non-English strings are machine-generated and should be reviewed by native speakers before the
  1.3.0 stable release ([#59](https://github.com/mad-coders/sylius-rma-plugin/issues/59)).

## [1.3.0-rc.6] - 2026-07-24

Sixth release candidate for the 1.3 line, adding a consent field type and finishing the admin
return-reason fixes on top of rc.5.

### Added

- **Return consent field type (external page or inline HTML)**: each return consent now has a field
  type that controls how it is presented next to its checkbox. `external_page` (the default) keeps
  the current behaviour - the checkbox shows the consent name and the required `slug` identifies a
  separate page with the full text. `inline` drops the slug requirement and renders the consent's
  `description` as HTML directly in the checkbox label, for a short consent with a link. The admin
  form gains a field-type selector with a short instruction, and the field type shows on the consent
  grid. Ships a Doctrine migration adding `field_type` with a default of `external_page`, so existing
  consents are unchanged. The inline description is rendered as trusted admin-authored HTML (no
  sanitizer) ([#56](https://github.com/mad-coders/sylius-rma-plugin/issues/56)).

### Fixed

- **A return consent can be created in the admin with its code**: the consent code field was rendered
  disabled on the create form for the same reason return reasons were (see #51) -
  `AddCodeFormSubscriber` locks the field whenever `getCode()` is not null, and `OrderReturnConsent`
  initialises its code to an empty string. The field is now added by the form type itself and only
  locked once the consent has a code, so a consent is no longer silently created with an empty code
  ([#56](https://github.com/mad-coders/sylius-rma-plugin/issues/56)).
- **A return reason no longer requires every locale to be filled in**: `ReturnReasonTranslationType`
  attached `NotBlank` to `name` and `slug` on every translation entry, while Sylius's
  `ResourceTranslationsType` marks only the default locale as required in the rendered form. In a
  store with more than one defined locale the form therefore looked optional for the extra languages
  but was rejected server-side, and the reason was never created. Only the default locale is
  required now; the other locales stay optional and fall back to it
  ([#54](https://github.com/mad-coders/sylius-rma-plugin/issues/54)).
- **The return reason admin screens are translated**: the `madcoders_rma.admin.*` and admin-facing
  `madcoders_rma.ui.*` keys used by the return reason index/new/edit pages, and their validator
  messages, existed only in `en`, so every other locale fell back to English (or rendered raw keys
  where the host application defines no `en` fallback). They are now provided in all eight locales
  the plugin ships (en, pl, de, fr, it, es, sv, da). The translated `slug` field is also relabelled
  from "Code" so it no longer collides with the resource's own code field, and the `"Not blank"`
  placeholder validator messages are replaced with real sentences
  ([#54](https://github.com/mad-coders/sylius-rma-plugin/issues/54)).

## [1.3.0-rc.5] - 2026-07-23

Fifth release candidate for the 1.3 line, a bug-fix pass over the customer return form and the
admin return reasons on top of rc.4, plus one deliberate behaviour change to the withdrawal form.

### Changed

- **`require_additional_information` now governs the withdrawal form too**: the flag had no effect
  there in either direction - the pre-shipment withdrawal form always collected the bank account
  number and never offered the account holder name or bank name, because Symfony resolves form type
  extensions by exact type name and `ReturnFormTypeExtension` listed only `ReturnFormType`
  (`WithdrawalReturnFormType` extends it in PHP, but its *form* parent is the plain form type). The
  extension now lists both types and `WithdrawalReturnFormType` no longer adds the bank account
  field itself, so the withdrawal form collects exactly what the return form collects: nothing when
  the flag is off (the default), all three refund fields when it is on. **Behavior change:** a shop
  relying on every withdrawal carrying a bank account number must now set
  `MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION=true`
  ([#52](https://github.com/mad-coders/sylius-rma-plugin/pull/52)).

### Fixed

- **Return form no longer 500s when a quantity is blank or missing from the submission**: the
  `returnQty` field was a `NumberType`, which reverse-transforms an empty or absent input to `null`.
  The form maps data into the entity before validation runs, so that `null` reached the int-typed
  `OrderReturnItem::setReturnQty()` and surfaced as an uncaught `TypeError` (HTTP 500) instead of a
  form error - `NotBlank` never got a chance to run. This hit the second return on an order whose
  items were already partly returned: a fully returned item has `maxQty = 0`, its row is hidden in
  the form, and its quantity input may not reach the submitted payload. The field is now an
  `IntegerType` (matching the `int` property and `integer` column, so a decimal input cannot reach
  the setter either) with `empty_data` of `0`, so a blank or missing quantity means "nothing
  returned for this item", consistent with how the summary, e-mail and PDF views already filter on
  `returnQty > 0`. A `GreaterThanOrEqual(0)` constraint rejects negative quantities
  ([#50](https://github.com/mad-coders/sylius-rma-plugin/pull/50)).
- **A return reason can be created in the admin again**: the code field on the create form was
  rendered disabled and required at the same time, so the form could not be completed. Sylius's
  `AddCodeFormSubscriber` locks the field whenever `getCode()` is not null, but `OrderReturnReason`
  initialises its code to an empty string, so the lock also applied to a brand new reason. The field
  is now added by the form type itself and only locked once the reason actually has a code, keeping
  the code immutable on the update form. Submitting the create form previously produced a reason
  with an empty code ([#51](https://github.com/mad-coders/sylius-rma-plugin/pull/51)).
- **Admin return reason form labels and messages are translated**: the form type asked for
  `madcoders_rma.admin.reason.form.*` while the catalogue defines `madcoders_rma.admin.reasons.form.*`,
  so every field label on the create/edit page rendered as a raw translation key. The code field's
  `NotBlank` message also pointed at a key copied from another project
  (`vsf_navi.admin.vsf_navi_item.form.code.not_blank`) and is now
  `madcoders_rma.validator.code.not_blank`. Adds the missing page headers
  (`madcoders_rma.ui.new_order_return_reason`, `madcoders_rma.ui.edit_order_return_reason`) and
  fixes the misspelled `descriptin` key ([#51](https://github.com/mad-coders/sylius-rma-plugin/pull/51)).

## [1.3.0-rc.4] - 2026-07-05

Fourth release candidate for the 1.3 line, a security hardening pass over the return and
withdrawal flows on top of rc.3.

### Security

- **Harden the RMA auth-code against brute force**: the emailed code is the single secret gating
  the return/withdrawal flow, and a successful guess can trigger an irreversible order cancellation
  via the instant-withdrawal path. The attempt limit is now a real lockout (verification hard-stops
  once attempts reach the maximum, before evaluating the guess), the code is invalidated on lockout,
  expiry and successful one-time use (so its hash cannot be replayed), it is generated with
  `random_int()` over an 8-digit keyspace and compared with `hash_equals()` (constant time). The
  code-request and verification endpoints are rate limited per client IP and order number by an
  in-plugin PSR-6 cache-backed throttler (no extra Composer dependency, only a cache pool),
  returning HTTP 429 with a `Retry-After` header when exceeded; the limiter sits behind the
  `madcoders_rma.limit_auth_attempts` feature flag (env `MADCODERS_RMA_LIMIT_AUTH_ATTEMPTS`,
  default on) ([#26](https://github.com/mad-coders/sylius-rma-plugin/issues/26)).
- **Send the return document to the order's customer, not a customer-supplied address**: the
  editable `customerEmail` form field was used verbatim as the recipient of the return-form e-mail
  and its attached PDF (which carries the customer's name, address and order lines), so a customer
  could redirect their own return document to an arbitrary address. The recipient is now re-derived
  from the order's customer and the submitted value is never read for the recipient; `NotBlank` and
  `Email` constraints are added on the field for input hygiene
  ([#28](https://github.com/mad-coders/sylius-rma-plugin/issues/28)).
- **Authorize the withdrawal success page**: `WithdrawalController::successIndex` rendered an
  `OrderReturn` looked up by its predictable return number (`RMA-{orderNumber}-{n}`) with no
  authorization check, an enumeration oracle for return existence and status. It is now gated on the
  same `OrderReturnVoter` check as the sibling withdrawal actions
  ([#27](https://github.com/mad-coders/sylius-rma-plugin/issues/27)).

## [1.3.0-rc.3] - 2026-06-23

Third release candidate for the 1.3 line, making the RMA e-mails self-contained, branded and
localized on top of rc.2.

### Changed

- **Self-contained, branded, localized RMA e-mails**: every customer e-mail (return confirmation,
  withdrawal requested/confirmed/cancelled/fallback, and the verification code) now renders the
  return (RMA) number, order number, the related items (name, SKU, quantity), a state-appropriate
  message and - when present - the full refund/bank details, so the e-mail is a complete record even
  when the return-form PDF is off (the default). The return-confirmation e-mail branches its
  instructions on `return_form_pdf_enabled` (print the attached form vs. "this e-mail is your
  confirmation"), and the verification e-mail now shows its order number. The shared `_returnSummary`
  partial renders the details, and every e-mail is wrapped by overridable `_header`/`_footer`
  partials (override at `templates/bundles/MadcodersSyliusRmaPlugin/Email/`) as the integration point
  for shop branding; the withdrawal e-mails now also receive the channel. E-mail copy is provided in
  8 locales (en, pl, de, fr, it, es, sv, da)
  ([#23](https://github.com/mad-coders/sylius-rma-plugin/issues/23)).

## [1.3.0-rc.2] - 2026-06-21

Second release candidate for the 1.3 line, adding item-level return control, configurable refund
details, and a pluggable return-number format on top of rc.1.

### Added

- **Non-returnable products**: an item-level rule that excludes specific products (perishables,
  hygiene/sealed goods, made-to-order items, gift cards) from the return flow even on an otherwise
  returnable order. Opt in by having the Sylius `Product` implement `NonReturnableProductInterface`
  and apply `NonReturnableProductTrait` (supplies the `non_returnable` column/accessors); the admin
  product form then gains a "Non-returnable" checkbox. A flagged product is never offered for return
  or persisted onto an `OrderReturn`, and an order whose items are all non-returnable shows "nothing
  to return". The decision lives behind an injectable `ProductReturnabilityCheckerInterface`. Ships a
  Doctrine migration adding `non_returnable` to `sylius_product`
  ([#18](https://github.com/mad-coders/sylius-rma-plugin/issues/18)).
- **Configurable "Additional information" on the return form**: an optional section collecting the
  refund bank details (bank account number validated as an IBAN, account holder name, and bank name
  / BIC-SWIFT), gated behind the `MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION` environment variable
  (default `false`). When off the section is hidden and not required; when on the three fields are
  rendered and required. Implemented as a `ReturnFormTypeExtension` with the flag behind
  `AdditionalInformationCheckerInterface` (shared with the Twig visibility check); values persist on
  `OrderReturn` and show in the admin and shop return views. The withdrawal flow always collects the
  bank account number regardless of the flag. Ships a Doctrine migration (`Version20260621000000`).
- **Pluggable return-number format** via `ReturnNumberGeneratorInterface`, with a default format of
  `RMA-{orderNumber}-{n}` (the sequence increments until the number is unique). Override the
  interface to customize how return numbers are generated.

### Changed

- Ignore the `guzzlehttp/guzzle` security advisories in the Composer audit policy to unblock
  `composer update` in CI; every `^6.5` release required transitively by Sylius 1.12 is flagged and
  there is no advisory-free version in range.

## [1.3.0-rc.1] - 2026-06-15

First release candidate for the 1.3 line, headlined by EU "right of withdrawal" support for
pre-shipment orders.

### Added

- **Pre-shipment withdrawal** (EU right of withdrawal): a not-yet-shipped order can be withdrawn
  (cancelled) instead of returned. Unpaid orders are withdrawn **instantly** (cancelling the Sylius
  order); paid orders raise a `withdrawal_request` that an admin resolves, with customer-side
  **item selection for partial withdrawals** ([#7](https://github.com/mad-coders/sylius-rma-plugin/issues/7)).
  The `return_status` state machine gains `withdrawal_request` and `withdrawn` states and the
  `request_withdrawal`, `withdraw`, and `fallback_to_return` transitions, each wired to its own
  customer/admin e-mail (requested, confirmed, fallback, cancelled). Ships the
  `WithdrawalController`/`AdminWithdrawalConfirmController`, state-machine notifiers, and a Doctrine
  migration (`Version20260612000000`).
- `allow_unpaid_withdrawal` configuration, backed by the `MADCODERS_RMA_ALLOW_UNPAID_WITHDRAWAL`
  environment variable (default `true`): when `false`, unpaid not-yet-shipped orders are not offered
  the withdrawal flow.
- Injectable RMA-path eligibility checkers that decide whether an order is offered a return,
  withdrawal, or instant withdrawal, each behind an interface for overriding:
  `ReturnEligibilityCheckerInterface`, `Withdrawal\WithdrawalEligibilityCheckerInterface`, and
  `Withdrawal\InstantCancellationEligibilityCheckerInterface`. Orders still in checkout (cart) are
  rejected by the eligibility checkers.
- README documentation for the withdrawal flow, the returns state machine (with Mermaid diagrams),
  a configuration reference table, and a Customizations chapter on overriding the eligibility
  checkers.
- CI "fixtures runnable" gate that loads the default Sylius + RMA fixtures suite end-to-end, plus a
  `make fixtures-test` target.

### Fixed

- Make the bundled default fixtures suite loadable via `sylius:fixtures:load`. The
  `madcoders_rma_order_return` fixture required an integer `customer_number` but asserted and stored
  it as a string, so no value satisfied both gates and the shipped fixture could never load; it now
  accepts an integer or string and casts to string before the setter
  ([#9](https://github.com/mad-coders/sylius-rma-plugin/issues/9)).
- Allow a null `description` in the return-reason and return-consent fixtures
  (`Assert::nullOrString`), matching their option definitions (default null, `string|null`). Loading
  either fixture without a description previously threw "Expected a string. Got: NULL".

### Changed

- Ignore the `guzzlehttp/psr7` security advisory in the Composer audit policy to unblock
  `composer update` in CI.

## [1.2.0] - 2026-06-09

### Changed

- Modernize `src/` to PHP 8.2 standards with Rector (typed properties, constructor property
  promotion) and remove unused injected dependencies. Reduce static-analysis debt by driving the
  PHPStan baseline down (293 -> 253 entries and counting; see
  [docs/adr-log/0012](docs/adr-log/0012-rector-and-php82-modernization.md) and
  [ai/tasks/12-phpstan-baseline-free.md](ai/tasks/12-phpstan-baseline-free.md)).

### Fixed

- Enforce the return deadline by the total number of days elapsed since shipment
  (`DateInterval::$days`) instead of the day-of-month component (`DateInterval::$d`). Previously a
  reason's deadline stopped being enforced once more than a calendar month had passed and
  eligibility flipped on/off around month and year boundaries
  ([#8](https://github.com/mad-coders/sylius-rma-plugin/issues/8)). The deadline decision now lives
  in a dedicated, injectable `ReturnDeadlineCheckerInterface`, wrapped by a
  `ReturnReasonEligibilityCheckerInterface` that resolves the order's shipment.

## [1.1.0] - 2026-06-07

### Changed

- Upgrade the plugin to Sylius `~1.12`, PHP `^8.2`, and Symfony `^6.4` (from Sylius
  `~1.8 || ~1.9`). Migrated the bundled test application to the Sylius 1.12 configuration.
- Return-form PDF generation is now **opt-in and off by default**
  (`madcoders_rma.return_form_pdf_enabled`): the confirmation email is sent without the PDF
  attachment and the print/download endpoints and links are disabled unless enabled. Removes the
  hard dependency on `wkhtmltopdf` from the default and CI paths.

### Added

- `madcoders_rma.return_form_pdf_enabled` feature flag (default `false`) gating all return-form
  PDF generation; exposed to templates via the Twig function
  `madcoders_rma_return_form_pdf_enabled()`.

- Make-based development workflow (`Makefile`) wrapping setup, tests, and static analysis.
- `make serve-test` target serving the test app in the `test` environment on
  `https://127.0.0.1:8081`, so the `@javascript` Behat suite runs against the test database
  instead of the dev server.
- `docker-compose.yml` providing MySQL 8 (host port 3307) and headless Chrome (port 9222) for
  the test suite.
- Architecture Decision Log under `docs/adr-log/`, project guides `AGENTS.md` and `ai/`.
- This `CHANGELOG.md`, adoption of Conventional Commits, and a `.gitmessage` template.
- GitHub Actions CI (`.github/workflows/ci.yml`): static analysis, unit tests, and the
  non-JavaScript Behat suite, driven through the Make targets.
- `make backend-test` target to create the test-environment database/schema.
- Ignore the unavoidable `api-platform/core` and `enshrined/svg-sanitize` security advisories
  for CI installs (`config.policy.advisories.ignore`); both are pinned with no advisory-free
  version by the Sylius 1.12 dependency tree.

### Removed

- Psalm and PhpSpec from the toolchain; static analysis is PHPStan `^2.0` (with
  `phpstan-baseline.neon`) and unit tests are PHPUnit.
- `easy-coding-standard.yml`, replaced by `ecs.php` (`sylius-labs/coding-standard ^4.0`).
- Bitbucket Pipelines (`bitbucket-pipelines.yml`), replaced by GitHub Actions.

## [1.0.0] - 2021-11-17

### Added

- Initial release of the RMA plugin for Sylius `~1.8 || ~1.9`.

[Unreleased]: https://github.com/mad-coders/sylius-rma-plugin/compare/2.0.0-rc.3...HEAD
[2.0.0-rc.3]: https://github.com/mad-coders/sylius-rma-plugin/compare/2.0.0-rc.2...2.0.0-rc.3
[2.0.0-rc.2]: https://github.com/mad-coders/sylius-rma-plugin/compare/2.0.0-rc.1...2.0.0-rc.2
[2.0.0-rc.1]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.4.0-rc.1...2.0.0-rc.1
[1.4.0-rc.3]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.4.0-rc.2...1.4.0-rc.3
[1.4.0-rc.2]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.4.0-rc.1...1.4.0-rc.2
[1.4.0-rc.1]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.1...1.4.0-rc.1
[1.3.1]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.2.0...1.3.0
[1.3.0-rc.8]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.7...1.3.0-rc.8
[1.3.0-rc.7]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.6...1.3.0-rc.7
[1.3.0-rc.6]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.5...1.3.0-rc.6
[1.3.0-rc.5]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.4...1.3.0-rc.5
[1.3.0-rc.4]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.3...1.3.0-rc.4
[1.3.0-rc.3]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.2...1.3.0-rc.3
[1.3.0-rc.2]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.3.0-rc.1...1.3.0-rc.2
[1.3.0-rc.1]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.2.0...1.3.0-rc.1
[1.2.0]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/mad-coders/sylius-rma-plugin/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/mad-coders/sylius-rma-plugin/releases/tag/1.0.0
