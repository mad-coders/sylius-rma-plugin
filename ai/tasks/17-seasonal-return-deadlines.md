# Task 17 - Seasonal return deadline rules

**Goal:** Let an admin define seasonal rules (for example "Christmas 2026"). Orders placed in a date window, in selected channels, get a longer return deadline on selected return reasons. The deadline is expressed either as a total number of days since the first shipment or as a fixed "return until" date.

- Status: **implemented** (see ADR 0017)
- Target line: `1.4`, released as `1.4.0-rc.3`, then forward-ported to `2.0`
- Tracking issue: [mad-coders/sylius-rma-plugin#99](https://github.com/mad-coders/sylius-rma-plugin/issues/99)
- Builds on: the per-order grace periods of task 16 / [ADR 0014](../../docs/adr-log/0014-per-order-grace-periods.md)
- Decision record: [ADR 0017](../../docs/adr-log/0017-seasonal-return-deadlines.md)

## Confirmed decisions

- N days is the **total** window counted from the first shipment's `shippedAt`, like `deadlineToReturn`. It is not added on top of the base deadline.
- An order qualifies by its placement date (`checkoutCompletedAt`), inclusive on both ends of the window.
- The **most generous** deadline wins across the base deadline and every qualifying rule. Per-order grace days extend the result.
- Rules are scoped **per channel**.

## Delivery

1. Implement on `feature/seasonal-return-deadlines`, this branch (cut from `origin/1.4`).
2. Open the PR to `1.4`, run code review, and merge once CI is green.
3. Release `1.4.0-rc.3`: a changelog commit plus a GitHub pre-release.
4. Forward-port to `2.0` in a separate PR. The admin panel goes through Twig hooks there.

## Acceptance Criteria

1. The admin "Return Manager" menu has a "Seasonal return deadlines" entry that opens a grid of rules. The grid shows the name, code, channels, the order placement window, the deadline (either "N days" or "until DATE") and enabled. An admin can create, edit and delete rules from the grid.
2. A rule has these fields:
   - a unique code (not editable after creation)
   - a name
   - enabled
   - one or more channels
   - one or more return reasons
   - "orders placed from" and "orders placed to" dates (both inclusive)
   - a deadline type of either "days" or "until date"
   - for "days", a whole number of days from 1 to 365; for "until date", a calendar date
3. Saving a rule fails with a visible validation message, and nothing is stored, when any of these hold:
   - the code is empty or duplicates another rule
   - no channel is selected
   - no reason is selected
   - "placed to" is before "placed from"
   - the type is "days" and the days are missing or outside 1-365
   - the type is "until date" and the date is missing or earlier than "placed to"
4. An order qualifies for a rule only if all of the following hold:
   - the rule is enabled
   - the order's channel is one of the rule's channels
   - the order's `checkoutCompletedAt` date falls between "placed from" and "placed to", inclusive
   An order placed one day before "placed from" or one day after "placed to" does not qualify.
5. For a qualifying order and a rule reason, a "days" rule with N days makes the reason available while the elapsed days since the first shipment's `shippedAt` are at most N. Example: N = 60 means available on day 60 and unavailable on day 61.
6. For a qualifying order and a rule reason, an "until date" rule makes the reason available up to and including that date, and unavailable from the next day.
7. The effective last return day for an order and reason is the latest of:
   - the reason's base deadline (`shippedAt` + `deadlineToReturn`)
   - the result of every qualifying rule that covers the reason

   A seasonal rule never shortens a deadline. Example: `deadlineToReturn` is 30 and a "days" rule gives 14, so the reason stays available until day 30.
8. When several rules qualify for the same order and reason, the most generous one applies.
9. A per-order grace period of G days on a reason extends the effective last return day by G days, whether that day comes from the base deadline or from a seasonal rule. Example: "until 31 January" plus a grace of 5 days means the reason is available until 5 February.
10. A rule does not change availability for orders that do not qualify (wrong channel, placed outside the window, or the rule is disabled), nor for reasons that the rule does not list.
11. When a rule makes at least one reason available for a `fulfilled` order that still has returnable quantity, the customer sees the Return button in the account order list and can open and submit both the account return form and the guest return form with that reason. Once the effective last return day has passed, the reason and the button disappear again.
12. A rule does not bypass the other eligibility rules. An order that is not `fulfilled`, has no shipment `shippedAt`, or has no returnable quantity left stays non-returnable, and a disabled reason stays unavailable.
13. On the admin order show page, the grace period panel's "last return day" column shows the effective last return day including seasonal rules. For each reason affected by a seasonal rule, it names the rule that applied.
14. Disabling or deleting a rule immediately returns the affected orders to their base deadline (plus any grace period). Deleting a channel or a return reason that a rule references does not cause an error.
15. A Doctrine migration creates the required storage. With no rules defined, every order behaves exactly as it did before the change, with no data edit.
16. All new menu, grid, form, validation and panel texts are translation keys with translations in en, pl, de, fr, it, es, sv and da.
17. A fixture can create seasonal rules, so the demo and Behat setup can use them.

## Technical Input

> **Note:** The following is based on a preliminary investigation of `origin/1.4`.

**Where to enforce (single seam, per ADR 0014)**

- Every deadline decision goes through `ReturnReasonEligibilityChecker::isEligible($order, $reason)` (`src/Services/Reason/ReturnReasonEligibilityChecker.php`). It is called from `ChoiceProvider::createAvailableReasons()`, which feeds:
  - the shop reason choices (`ReturnFormType`)
  - `RmaVerificationPossibilityOfReturn::verificationForButtonRender()`, which is used by the Twig functions, `ReturnController` and `ShopManagementController`
- Keep `ReturnDeadlineCheckerInterface` and `GraceAwareReturnDeadlineCheckerInterface` unchanged.
- Suggested shape:
  - Add `SeasonalReturnDeadlineResolverInterface::getSeasonalLastReturnDay(OrderInterface $order, OrderReturnReasonInterface $reason, \DateTimeInterface $shippedAt): ?\DateTimeImmutable`. It returns the latest seasonal day, or null when no rule qualifies.
  - In the eligibility checker, a reason is eligible if the existing base check (with grace) passes **or** if the seasonal day + grace days is on or after today.
  - Because "most generous wins" is a maximum, OR-ing the checks matches AC 7-9 exactly.
  - Applications that replaced the checker keep working.
- The resolver loads the rules for the order's channel once per request and caches them per order, the same way `ReturnReasonGracePeriodResolver` does (`ResetInterface`). This avoids N+1 queries on the account order list.
- `OrderGracePeriodOverviewProvider` duplicates the "last return day" arithmetic. Route it through the same resolver, so the admin panel and the shop cannot disagree.
- **Pitfall (from #67):** never shift `shippedAt` or `checkoutCompletedAt` to emulate an extension, because `DateInterval::$days` is unsigned. Compare dates with a day-level comparison (`Y-m-d`) for "until date" rules.
- Add a small plugin-internal clock (`ClockInterface` with a system implementation) for the new code, so the tests for the window and "until date" boundaries are deterministic. `symfony/clock` needs Symfony 6.2+, which Sylius 1.12 does not guarantee.

**Storage**

- A new resource, `SeasonalReturnDeadline`, as an XML mapped superclass registered in `src/DependencyInjection/Configuration.php`:
  - `code` (unique), `name`, `enabled`
  - `placedFrom` and `placedTo` (date)
  - `type` (`days` | `until_date`), `days` (nullable int), `untilDate` (nullable date)
  - timestamps
  - many-to-many to `sylius_channel` and to `madcoders_rma_order_return_reason`, using join tables with `ON DELETE CASCADE`
- A migration after `Version20261007000000`.
- ADR 0017 records the rule model and the "most generous wins, grace stacks" semantics.

**Admin UI (1.4)**

- Follow the return reason CRUD pattern:
  - a `sylius.resource` route in `src/Resources/config/routing/admin_routing.yml`
  - a grid under `src/Resources/config/grids/`
  - a form type with a type toggle (days / until date), with a class-level constraint for AC 3
  - a menu entry in `src/Ui/Menu/AdminMenuListener.php`
- Panel change: add the applied rule name to `GracePeriodOverviewRow` and `Admin/Order/GracePeriod/_panel.html.twig`.

**Tests**

- Unit:
  - the resolver: window boundaries on both ends, channel mismatch, disabled rule, overlapping rules, days vs until date
  - the eligibility checker: base vs seasonal maximum, grace stacking on a seasonal day, and a replaced non-grace checker
  - the form validation
  - the overview provider
- Behat:
  - `features/managing_seasonal_return_deadlines.feature`: admin CRUD and validation
  - `features/seasonal_return_deadline_as_{guest,signed_in_customer}.feature`: an order placed in the window and past the base deadline still shows the button and the reason. An order placed outside the window does not. After the seasonal day passes, the reason disappears.
- Regression: the existing `@managing_return_grace_periods` and return-form suites stay green.
