# 0017 - Seasonal return deadlines: rule resources, "most generous wins" and grace stacking

- **Status:** Accepted
- **Date:** 2026-11-30

## Context

Issue [#99](https://github.com/mad-coders/sylius-rma-plugin/issues/99) asks for holiday-style
return policies: orders placed between two dates, in selected channels, get a longer return
window on selected reasons, expressed either as a number of days or as a fixed "return until"
date. Until now a reason had one global `deadlineToReturn` (days since the first shipment), and the
only per-order extension was the grace period of [ADR 0014](0014-per-order-grace-periods.md).

Confirmed product decisions:

- "N days" is a **total** window counted from the first shipment, like `deadlineToReturn`.
- An order qualifies by its placement date (`checkoutCompletedAt`), inclusive on both ends.
- The **most generous** deadline wins; a rule never shortens a reason's deadline.
- Per-order grace days extend whichever deadline is effective.
- Rules are scoped per channel.

## Decision

- A rule is a new Sylius resource, `SeasonalReturnDeadline` (ADR 0001, XML mapped superclass per
  ADR 0002), with many-to-many links to `sylius_channel` and to the return reasons through join
  tables with `ON DELETE CASCADE`, so deleting a channel or a reason never breaks a rule. Rules are
  shop configuration, so they get a standard admin CRUD (grid, resource routes, menu entry).
- A `SeasonalReturnDeadlineResolverInterface` returns the most generous matching rule as a
  `SeasonalDeadlineMatch`: the last return day (shown to admins) and an **exclusive end instant**.
  A "days" rule ends at `shippedAt + (N + 1)` days, the same boundary as the base elapsed-days
  check (`elapsed days <= deadline`); an "until date" rule ends at the midnight after that date.
  Comparing end instants makes "days" and "until date" rules comparable.
- `ReturnReasonEligibilityChecker` keeps the base check (with grace) unchanged and, only when it
  fails, accepts the reason if the seasonal match is still open with the grace days added. Because
  "most generous wins" is a maximum, this OR is exactly the maximum. The deadline checker
  interfaces (ADR 0014) are untouched, so a replaced checker keeps working and seasonal rules still
  apply on top of it.
- The resolver loads the enabled rules once per request and filters them in memory
  (`ResetInterface`), like the grace period resolver, so order lists do not run one query per order
  and reason.
- `OrderGracePeriodOverviewProvider` uses the same resolver for the admin "last return day", so the
  admin panel and the shop cannot disagree; the panel names the rule when it sets that day.
- Time-dependent code takes a plugin `ClockInterface` (system implementation by default) so
  boundaries are testable. `symfony/clock` is not used because it needs Symfony 6.2+, which the
  Sylius 1.12 line does not guarantee.

## Consequences

- New deadline rules keep going through the single seam of ADR 0014
  (`ReturnReasonEligibilityChecker`), as alternatives that can only lengthen a window.
- Dates are compared at day level in the application's default timezone, the same as the existing
  deadline checks.
- Rules apply retroactively: creating a rule after the season covers orders already placed in its
  window, and disabling or deleting a rule immediately returns those orders to their base deadline.
- The 2.0 line needs its own admin templates (Twig hooks / Sylius 2 grids); the entity, resolver,
  checker change, form and translations carry over. On 2.0 (where this ADR is 0017; it is 0015
  on 1.x) the CRUD uses the shared Sylius 2 crud templates without a custom form template, and the
  order panel shows the seasonal last return day as the last accepted moment
  (`endsBefore + grace - 1 second`), consistent with the 2.0 grace period panel.
