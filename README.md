# [Madcoders](https://www.madcoders.co) Sylius RMA Plugin

[![Latest Version](https://img.shields.io/packagist/v/madcoders/sylius-rma-plugin.svg)](https://packagist.org/packages/madcoders/sylius-rma-plugin)
[![CI](https://github.com/mad-coders/sylius-rma-plugin/actions/workflows/ci.yml/badge.svg)](https://github.com/mad-coders/sylius-rma-plugin/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/madcoders/sylius-rma-plugin.svg)](composer.json)
[![License](https://img.shields.io/badge/license-EUPL--1.2-blue.svg)](LICENSE)

Sylius RMA (Return Merchandise Authorization) plugin by Madcoders lets customers create a return
form and submit a return request from a delivered order.

## Features
- return form for both guest and signed-in customers
- customers select the items and quantities to return from a delivered order
- pre-shipment withdrawal: a not-yet-shipped order can be withdrawn (cancelled) instead of returned -
  instantly when unpaid, or via admin approval with item selection (partial withdrawals) when paid -
  see [Returns state machine](#returns-state-machine)
- customers choose a return reason for the request
- customers are notified by e-mail at each step of the process
- optional PDF return form (opt-in, off by default - see [below](#optional-enable-the-return-form-pdf))
- merchant-defined return reasons, optionally limited by time since shipment
- per-order grace periods: an admin can give one order extra days on a return reason (see
  [below](#per-order-return-grace-periods))
- seasonal return deadlines: orders placed in a date window get a longer return window on chosen
  reasons (see [below](#seasonal-return-deadlines))
- merchant-defined terms and conditions the customer must accept before submitting the form
- return management area in the Sylius admin

## Requirements
| | Version |
| :--- | :--- |
| PHP  | 8.2+ (8.3+ for Sylius 2.3) |
| Sylius | 2.2, 2.3 |
| Symfony | 7.3+ (the plugin registers its Twig functions with `#[AsTwigFunction]`, which TwigBundle supports from 7.3) |

CI tests two combinations: PHP 8.2 with Sylius 2.2, and PHP 8.3 with Sylius 2.3, both on
Symfony 7.4.

## Installation

1. Add as dependency in `composer.json`
```shell
composer require madcoders/sylius-rma-plugin:^2.0@rc
```

2. Enable plugin in `config/bundles.php`:
```php
Madcoders\SyliusRmaPlugin\MadcodersSyliusRmaPlugin::class => ['all' => true],
```    

3. Import required config in `config/packages/_sylius.yaml` file:
```yaml
imports:
    - { resource: "@MadcodersSyliusRmaPlugin/Resources/config/config.yml" }
```  

4. Import routes `config/routes.yaml` file:
```yaml
madcoders_sylius_rma_plugin:
    resource: "@MadcodersSyliusRmaPlugin/Resources/config/routing.yml"
```
5. Run migrations:
```bash
php bin/console doctrine:migrations:migrate
```

## Configuration

All settings live under the `madcoders_sylius_rma` key (`config/packages/madcoders_sylius_rma.yaml`) and are
optional; the defaults below match the plugin's out-of-the-box behaviour.

| Setting | Env var | Type | Default | Effect |
| :--- | :--- | :--- | :--- | :--- |
| `return_form_pdf_enabled` | - | bool | `false` | Generate the return-form PDF (email attachment + print/download links); requires a reachable Gotenberg instance. See [below](#optional-enable-the-return-form-pdf). |
| `gotenberg_url` | `GOTENBERG_URL` | string | `http://127.0.0.1:3000` | Base URL of the Gotenberg instance used to render the PDF. Only used when `return_form_pdf_enabled` is true. |
| `allow_unpaid_withdrawal` | `MADCODERS_RMA_ALLOW_UNPAID_WITHDRAWAL` | bool | `true` | Offer instant withdrawal of unpaid, not-yet-shipped orders (cancels the Sylius order). When `false`, unpaid orders are not offered withdrawal. See [below](#optional-instant-withdrawal-of-unpaid-orders). |
| `require_additional_information` | `MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION` | bool | `false` | Show and require the "Additional information" section (bank account number, account holder name, bank name / BIC-SWIFT) for refund handling on the return **and** withdrawal forms. When `false`, the section is hidden and not required. See [below](#optional-require-additional-information-on-the-return-form). |
| `limit_auth_attempts` | `MADCODERS_RMA_LIMIT_AUTH_ATTEMPTS` | bool | `true` | Rate-limit the guest auth-code endpoints (code request and verification) per client IP and order number; over the limit they return HTTP 429 with `Retry-After`. Set to `false` only when the application already has its own rate limiter. |
| `resources.*` | - | map | Sylius defaults | Standard Sylius ResourceBundle overrides (model / interface / controller / factory / repository / form) for the plugin's entities. |

Store data managed in the **Sylius admin** rather than config files: the return address per channel,
return reasons (with optional time-since-shipment deadlines), and the consents a customer must accept.

### Optional: enable the return-form PDF

PDF generation (the confirmation-email attachment and the print/download links) is **off by
default** and requires a reachable [Gotenberg](https://gotenberg.dev/) instance (a Docker-based
HTTP API for document conversion, built on headless Chromium). To enable it:

```yaml
# config/packages/madcoders_sylius_rma.yaml
madcoders_sylius_rma:
    return_form_pdf_enabled: true
    gotenberg_url: '%env(GOTENBERG_URL)%' # defaults to http://127.0.0.1:3000
```

For local development, `docker-compose.yml` includes a `gotenberg` service - `make docker-up-all`
starts it alongside MySQL and Chrome. In production, run Gotenberg as its own container/service
and point `GOTENBERG_URL` at it.

See [ADR 0013](docs/adr-log/0013-gotenberg-pdf-generation.md).

### Optional: instant withdrawal of unpaid orders

When a not-yet-shipped order is **unpaid**, it is withdrawn instantly (the Sylius order is cancelled
and the return resolves straight to `withdrawn`, with no admin step). This is **on by default**.
Paid orders are always withdrawable via admin approval regardless of this flag.

Toggle it with the `MADCODERS_RMA_ALLOW_UNPAID_WITHDRAWAL` environment variable:

```dotenv
# .env
MADCODERS_RMA_ALLOW_UNPAID_WITHDRAWAL=false
```

or override the parameter directly:

```yaml
# config/packages/madcoders_sylius_rma.yaml
madcoders_sylius_rma:
    allow_unpaid_withdrawal: false
```

When disabled, an unpaid order is not offered the withdrawal flow at all.

### Return consents: external page vs inline HTML

Each return consent (managed in the Sylius admin) has a **field type** that controls how it is shown
next to its checkbox on the return form:

- **External page** (default): the checkbox shows the consent **name**, and the **slug** identifies a
  separate page holding the full consent text (the **description**). The slug is required. This is the
  behaviour every existing consent keeps - the field type is added with a migration that defaults to
  `external_page`, so nothing changes until you opt a consent into `inline`.
- **Inline HTML**: the **slug** is not required, and the **description** is rendered as HTML directly in
  the checkbox label - use it for a short consent with a link, e.g.
  `I accept the <a href="...">terms</a>`. The description is rendered as-is (the admin is trusted), so
  only enter HTML you control.

The admin create/edit consent form carries a short instruction describing both options.

### Optional: require additional information on the return form

The return form can collect the bank details needed to handle a refund: **bank account number**
(validated as an IBAN), **account holder name**, and **bank name / BIC-SWIFT**. This "Additional
information" section is **off by default** - the section is hidden and none of its fields are
required, so a customer can submit a return without bank details. The same applies to the
withdrawal form, which the flag governs identically.

Enable it with the `MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION` environment variable:

```dotenv
# .env
MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION=true
```

or override the parameter directly:

```yaml
# config/packages/madcoders_sylius_rma.yaml
madcoders_sylius_rma:
    require_additional_information: true
```

When enabled, the section is rendered on the return form and on the pre-shipment withdrawal form,
and all three fields are required on both. The values are persisted on the `OrderReturn` and shown
(when present) in the admin and shop account return views.

> **Note for upgrades:** before 1.3.0-rc.5 the withdrawal form always collected the bank account
> number regardless of this flag. It now follows the flag like the return form does, so with the
> flag off (the default) a withdrawal no longer asks for bank details at all. If your refund process
> depends on having an account number for every withdrawal, turn the flag on.

### Optional: mark products as non-returnable

Some products cannot be taken back (perishables, hygiene/sealed goods, made-to-order items, gift
cards). Return eligibility is normally decided per order; this adds an **item-level** rule so such
products are excluded from the return flow even on an otherwise returnable order.

Once enabled (see below), the admin product form gains a **"Non-returnable"** checkbox. With it
ticked:

- a variant of that product is never offered for return and is never persisted onto an
  `OrderReturn`;
- an order whose items are **all** non-returnable shows "nothing to return" (the start-return button
  is hidden), exactly like an ineligible order;
- the flag removes the line regardless of remaining quantity.

Out of the box every product is returnable. To enable the flag, have your Sylius `Product` model
implement [`NonReturnableProductInterface`](src/Entity/NonReturnableProductInterface.php) and apply
[`NonReturnableProductTrait`](src/Entity/NonReturnableProductTrait.php) (the trait supplies the
`non_returnable` column and accessors):

```php
// src/Entity/Product/Product.php
use Doctrine\ORM\Mapping as ORM;
use Madcoders\SyliusRmaPlugin\Entity\NonReturnableProductInterface;
use Madcoders\SyliusRmaPlugin\Entity\NonReturnableProductTrait;
use Sylius\Component\Core\Model\Product as BaseProduct;

#[ORM\Entity]
#[ORM\Table(name: 'sylius_product')]
class Product extends BaseProduct implements NonReturnableProductInterface
{
    use NonReturnableProductTrait;
}
```

Then run the plugin migration (it adds the `non_returnable` column to `sylius_product`). The
checkbox is added to the admin product form automatically (a form-type extension, rendered in the
`sylius_admin.product.{create,update}.content.form.sections.general` Twig hooks) once the model
implements the interface. To
source the flag from somewhere other than the product entity, replace
[`ProductReturnabilityCheckerInterface`](#customizations).

### Per-order return grace periods

A return reason is available while the number of days since the order's first shipment does not
exceed the reason's deadline. When support agrees an exception with one customer (the parcel was
delayed, the customer was abroad), an admin can extend a reason **for that order only** instead of
raising the deadline for everyone.

The Sylius admin order page shows a **"Return grace periods"** panel listing every enabled reason
with its deadline, the extra days granted for the order and the resulting last return day. From
there an admin can:

- grant extra days (a whole number from 1 to 365, with an optional note) on one reason - granting
  again on the same reason changes the existing grant;
- revoke a grant, so the reason falls back to its normal deadline immediately.

With a 14-day reason and 10 extra days, the reason is offered until day 24 after shipment for that
order; other orders and other reasons keep their normal deadline. A grace period never makes an
unshipped, unfulfilled or fully returned order returnable, and never re-enables a disabled reason.
Every grant, change and revocation is recorded with the admin's name, the time and the note, and
listed on the same panel.

Grace periods are stored in their own tables (run the plugin migrations). If you replaced the
deadline checker (`ReturnDeadlineCheckerInterface`), implement
[`GraceAwareReturnDeadlineCheckerInterface`](src/Services/Reason/GraceAwareReturnDeadlineCheckerInterface.php)
for grace periods to apply; a checker that does not implement it keeps the base deadline.

### Seasonal return deadlines

For a holiday policy such as "everything bought between Black Friday and Christmas can be returned
until 31 January", open **Return Manager > Seasonal return deadlines** in the Sylius admin and add a
rule with:

- the channels and the return reasons it applies to;
- the order placement window ("orders placed from" and "to", both days included), checked against
  the date the order was placed;
- the deadline, either a **number of days** (1-365, the total days since the first shipment, like a
  reason's own deadline) or a **return until** date (the last day a return is accepted).

A rule only ever lengthens a reason's window: for an order placed in the window, the reason is
offered until the latest of its own deadline and every matching rule. A per-order grace period adds
its extra days on top of that, and the admin order panel shows the resulting last return day and
which rule set it. Disabling or deleting a rule returns the orders to their normal deadline
immediately. Like grace periods, rules never make an unshipped, unfulfilled or fully returned order
returnable, and never re-enable a disabled reason.

Rules are stored in their own tables (run the plugin migrations). The fixture
`madcoders_rma_seasonal_return_deadline` can create them, e.g. for a demo store.

## Returns state machine

Every return form is an `OrderReturn` entity driven by a single
[Symfony Workflow state machine](src/Resources/config/config.yml) (workflow `return_status`,
property `orderReturnStatus`), used through the Sylius state-machine abstraction
(`Sylius\Abstraction\StateMachine\StateMachineInterface`). A form is created in `draft` and then moves through the
graph depending on whether the customer is filing a **return** or **withdrawing**
(cancelling) a pre-shipment order. The same graph also carries the admin-side resolution
of a withdrawal request.

States: `draft`, `new`, `completed`, `canceled`, `withdrawal_request`, `withdrawn`.

### Full graph

```mermaid
stateDiagram-v2
    [*] --> draft: form created

    draft --> new: new
    new --> completed: complete

    draft --> canceled: cancel
    new --> canceled: cancel

    draft --> withdrawn: withdraw
    draft --> withdrawal_request: request_withdrawal
    withdrawal_request --> withdrawn: withdraw
    withdrawal_request --> new: fallback_to_return

    completed --> [*]
    canceled --> [*]
    withdrawn --> [*]
```

### Standard return flow

A customer fills in the return form for a delivered order. On submit the `new` transition
moves the form out of `draft`; an admin then either completes or cancels it.

```mermaid
stateDiagram-v2
    [*] --> draft: customer starts return form
    draft --> new: new (form submitted)
    new --> completed: complete (admin)
    new --> canceled: cancel (admin)
    draft --> canceled: cancel
    completed --> [*]
    canceled --> [*]
```

### Withdrawal (pre-shipment) flow

A withdrawal always ends in the terminal `withdrawn` state. Whether it gets there instantly (with
the whole Sylius order cancelled) or via admin approval is decided by two checkers:

- [`WithdrawalEligibilityChecker::isWithdrawable()`](src/Services/Withdrawal/WithdrawalEligibilityChecker.php)
  - is the withdrawal flow offered at all? (placed, not shipped, not a cart; unpaid only when the
  `allow_unpaid_withdrawal` flag is on).
- [`InstantCancellationEligibilityChecker::isEligible()`](src/Services/Withdrawal/InstantCancellationEligibilityChecker.php)
  - true when the order is **not paid**, so it can be withdrawn instantly with nothing to refund.

When instant-eligible (unpaid), the customer confirms in one click and the form fast-forwards
straight to `withdrawn` via the `withdraw` transition, cancelling the whole Sylius order.

When paid/authorized, the customer instead sees the **same item-selection screen as a standard
return** ([`WithdrawalReturnFormType`](src/Form/Type/WithdrawalReturnFormType.php) over
`Return/view.html.twig`) and can choose which items/quantities to withdraw - a **partial withdrawal**
is allowed. Submitting raises a `withdrawal_request` that an admin resolves: confirming it
(`withdraw` -> `withdrawn`) records the withdrawal but **does not** cancel the Sylius order, because
the request may be partial - the refund and any order cancellation stay manual admin actions; or
handling it as a normal return (`fallback_to_return` -> `new`). Either way the withdrawn quantities
are claimed and cannot be returned again (`MaxQtyCalculator` counts every non-`draft` return).

```mermaid
stateDiagram-v2
    [*] --> draft: customer requests withdrawal
    state instant_eligible <<choice>>
    draft --> instant_eligible
    instant_eligible --> withdrawn: withdraw\n(unpaid, whole order cancelled)
    instant_eligible --> withdrawal_request: request_withdrawal\n(paid, item selection, needs approval)
    withdrawal_request --> withdrawn: withdraw (admin confirm, order NOT cancelled - manual refund)
    withdrawal_request --> new: fallback_to_return (admin, handle as return)
    withdrawn --> [*]
```

### Transitions and notifications

Several transitions trigger follow-up work (changelog updates and customer e-mails) through
`workflow.return_status.completed.<transition>` listeners in
`Madcoders\SyliusRmaPlugin\Workflow\OrderReturnWorkflowSubscriber`. The `withdraw` transition is
declared from both `draft` and `withdrawal_request`; the listener branches on the from-place so
the instant (customer) and admin-approved cases send different notifications:

| Transition | From | To | Follow-up (workflow listener) |
| :--- | :--- | :--- | :--- |
| `new` | `draft` | `new` | - |
| `complete` | `new` | `completed` | changelog update |
| `cancel` | `draft`, `new` | `canceled` | changelog update |
| `request_withdrawal` | `draft` | `withdrawal_request` | withdrawal-requested e-mail |
| `withdraw` | `draft` | `withdrawn` | instant withdrawal e-mail (customer) |
| `withdraw` | `withdrawal_request` | `withdrawn` | resolution (confirmed) e-mail (admin) |
| `fallback_to_return` | `withdrawal_request` | `new` | resolution (fallback) e-mail |

## Customizations

Which RMA path an order is offered - return, withdrawal, or instant withdrawal - is decided by small
single-method **eligibility checkers**. Each one implements an interface and is registered under a
service id that the plugin injects everywhere it is used (controllers, the
[`rma_order_can_start_rma()`](#returns-state-machine) Twig function, the reason provider), so you can
change a rule for the whole plugin by decorating that service id.

| Interface (`Madcoders\SyliusRmaPlugin\Services\...`) | Method | Decides | Default service id (`madcoders.sylius_rma_plugin.services...`) |
| :--- | :--- | :--- | :--- |
| `ReturnEligibilityCheckerInterface` | `isReturnable(OrderInterface)` | whether a (post-shipment) order can be returned | `.return_eligibility_checker` |
| `Withdrawal\WithdrawalEligibilityCheckerInterface` | `isWithdrawable(OrderInterface)` | whether a (pre-shipment) order is offered withdrawal at all | `.withdrawal.eligibility_checker` |
| `Withdrawal\InstantCancellationEligibilityCheckerInterface` | `isEligible(OrderInterface)` | within withdrawal, instant (unpaid) vs admin approval (paid) | `.withdrawal.instant_cancellation_eligibility_checker` |
| `Reason\ReturnReasonEligibilityCheckerInterface` | `isEligible(OrderInterface, OrderReturnReasonInterface)` | whether a given return reason is offered (deadline since shipment) | `.reason.return_reason_eligibility_checker` |
| `ProductReturnabilityCheckerInterface` | `isReturnable(ProductVariantInterface)` | whether a single ordered variant may be added to a return (item-level) | `.product_returnability_checker` |

To replace one, implement its interface and decorate the default service id. The plugin's own
services reference that id, so re-aliasing the interface alone would not reach them:

```yaml
# config/services.yaml
services:
    # take over the rule everywhere it is used
    App\Rma\MyWithdrawalEligibilityChecker:
        decorates: madcoders.sylius_rma_plugin.services.withdrawal.eligibility_checker
```

Prefer to keep the default behaviour and only add to it? Pass the decorated service in:

```yaml
services:
    App\Rma\MyWithdrawalEligibilityChecker:
        decorates: madcoders.sylius_rma_plugin.services.withdrawal.eligibility_checker
        arguments: ['@.inner']
```

Note that the default `WithdrawalEligibilityChecker` receives the
[`allow_unpaid_withdrawal`](#configuration) flag as a constructor argument; a full replacement is
responsible for honouring that flag itself if it still applies.

### Customize the e-mails

Every RMA e-mail is self-contained: it renders the return (RMA) number, the order number, the
returned items, a state-appropriate message and - when provided - the refund (bank) details, so the
customer gets a complete record even when the [return-form PDF](#optional-enable-the-return-form-pdf)
is off. The copy lives under the `madcoders_rma.email.*` translation keys (English plus pl, de, fr,
it, es, sv, da).

Each e-mail is wrapped by an overridable **header** and **footer** partial - the integration point
for your shop's branding. Override them in your application (they receive the `channel` in context):

```
templates/bundles/MadcodersSyliusRmaPlugin/Email/_header.html.twig
templates/bundles/MadcodersSyliusRmaPlugin/Email/_footer.html.twig
```

The shared `_returnSummary.html.twig` partial renders the details block and can be overridden the
same way.

## Development

Requires PHP 8.2, Composer, Docker (for the database) and Node/Yarn (for the test
application assets). Run `make help` to list every available command.

### Quick start

```bash
make setup        # composer install + start MySQL (docker) + build assets + create schema
make test         # PHPUnit + non-JS Behat
make static       # PHPStan + ECS
```

`make setup` is a one-shot bootstrap. It is equivalent to:

```bash
make install      # composer install
make docker-up    # start the MySQL 8 container on host port 3307
make frontend     # yarn install + encore build + assets:install
make backend      # create the test database and schema
```

### Docker

The bundled `docker-compose.yml` provides the services the test suite needs:

```bash
make docker-up        # MySQL 8 only (host port 3307, to avoid a local MySQL on 3306)
make docker-up-all    # MySQL 8 + headless Chrome (for the @javascript Behat suite)
make docker-down      # stop and remove the containers
```

The test application reads `DATABASE_URL=mysql://root:rma@127.0.0.1:3307/...` from
`tests/Application/.env`.

### Tests

```bash
make phpunit          # unit / component tests
make behat            # non-JavaScript Behat suite
make behat-js         # JavaScript Behat suite (needs `make docker-up-all` + a running server)
```

### Static analysis & code style

```bash
make static           # phpstan + ecs (no changes)
make fix              # auto-fix code style with ECS
```

PHPStan runs against a committed baseline (`phpstan-baseline.neon`) so only new
issues fail the build.

### Pre-commit hook

A git hook auto-fixes code style and verifies static analysis and unit tests before each
commit. Install it once per clone:

```bash
make install-hooks    # sets git core.hooksPath to .githooks
```

On every `git commit` it runs `make pre-commit`, which:

1. runs `ecs --fix` on staged PHP files and re-stages the result,
2. runs PHPStan, ECS and PHPUnit, aborting the commit if any of them fail.

Bypass it in an emergency with `git commit --no-verify`.

### Commit messages & changelog

Commits follow [Conventional Commits](https://www.conventionalcommits.org/)
(see [ADR 0009](docs/adr-log/0009-conventional-commits.md)); `make install-hooks` also installs
the `.gitmessage` template. Notable changes are recorded in [CHANGELOG.md](CHANGELOG.md) under
`[Unreleased]`.

* See also [How to contribute](docs/CONTRIBUTING.md)

## License

This library is under the [EUPL 1.2](LICENSE) license.

## Credits

![madcoders logo](docs/img/madcoders-logo-slogan.png)

Developed by [MADCODERS](https://madcoders.co)    
Architects of this package:
- [Piotr Lewandowski](https://github.com/plewandowski)
- [Leonid Moshko](https://github.com/LeoMoshko)

<a href="https://www.buymeacoffee.com/madcoders" target="_blank"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me A Coffee" style="height: 60px !important;width: 217px !important;" ></a>
