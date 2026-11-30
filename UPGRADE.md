# UPGRADE FROM 1.x TO 2.0

Plugin 2.0 runs on Sylius 2. It is a major release because Sylius 2 replaces the two
extension mechanisms the 1.x plugin was built on: the winzou state machine (now Symfony
Workflow) and `sylius_ui` template events with SemanticUI markup (now `sylius/twig-hooks` with
Tabler/Bootstrap). The plugin's features, routes, translations, configuration keys and database
tables are unchanged. Upgrade Sylius first (see the Sylius `UPGRADE-2.0.md`), then the plugin.

Upgrading from the newest 1.x release (1.3.1 or 1.4.0-rc.1) is the shortest path: every 1.x fix
and feature up to those releases is included in 2.0.

## Platform requirements

| | 1.x | 2.0 |
| :--- | :--- | :--- |
| Sylius | `>=1.12,<1.14` | `^2.2` (2.2 and 2.3 are tested) |
| PHP | `^8.2` | `^8.2` (Sylius 2.3 itself needs `^8.3`) |
| Symfony | `^6.4` | `^7.3` (TwigBundle 7.3+ for `#[AsTwigFunction]`; enforced by a Composer conflict) |

## Composer

```bash
composer require madcoders/sylius-rma-plugin:^2.0@rc
```

Return-form PDFs are rendered by Gotenberg, as on 1.3+. If you come from a release before
1.3.0-rc.8, read the 1.3.0 section below for `gotenberg_url` / `GOTENBERG_URL`.

## Bundles and configuration

- Keep `Madcoders\SyliusRmaPlugin\MadcodersSyliusRmaPlugin::class => ['all' => true]` in
  `config/bundles.php`. The plugin no longer needs `winzouStateMachineBundle`; remove it unless
  your own code still uses winzou.
- The config import (`@MadcodersSyliusRmaPlugin/Resources/config/config.yml`) and the routing
  import (`@MadcodersSyliusRmaPlugin/Resources/config/routing.yml`) are unchanged. The imported
  config now declares the return workflow under `framework.workflows` and the plugin's Twig hooks.
- The `madcoders_sylius_rma` configuration keys (`return_form_pdf_enabled`, `gotenberg_url`,
  `allow_unpaid_withdrawal`, ...) are unchanged.

## Database

Run the plugin migrations:

```bash
bin/console doctrine:migrations:migrate
```

The 2.0 line ships no migration of its own; it has the same migrations, with the same
versions, as 1.4.0-rc.1, so nothing runs twice. Coming from 1.3.0 or older you also get
`Version20260914000000` (return consent slug becomes nullable; empty slugs become NULL), and
from any 1.3.x `Version20261007000000` (grace period tables).

Since 2.0.0-rc.3 the line also has `Version20261130000000` (seasonal return deadline rules, #99),
the same version as in 1.4.0-rc.3: it creates `madcoders_rma_seasonal_return_deadline` and its
channel and reason join tables. Coming from 1.4.0-rc.3 or newer it has already run.

## Return state machine: winzou to Symfony Workflow

The return lifecycle is a Symfony Workflow named `return_status`
(`OrderReturnInterface::GRAPH`), type `state_machine`, on the `orderReturnStatus` property, used
through the Sylius state-machine abstraction. Places and transitions keep their 1.x names
(`OrderReturnInterface::TRANSITION_*` constants), so the `_sylius.state_machine` admin routes
keep working. See [ADR 0015](docs/adr-log/0015-symfony-workflow-state-machine.md).

- **Applying transitions:** inject `Sylius\Abstraction\StateMachine\StateMachineInterface`
  (service `sylius_abstraction.state_machine`) instead of `SM\Factory\FactoryInterface`:

  ```php
  // 1.x
  $stateMachine = $this->stateMachineFactory->get($orderReturn, OrderReturnInterface::GRAPH);
  $stateMachine->apply(OrderReturnInterface::TRANSITION_COMPLETE);

  // 2.0
  $this->stateMachine->apply($orderReturn, OrderReturnInterface::GRAPH, OrderReturnInterface::TRANSITION_COMPLETE);
  ```

- **Callbacks:** winzou `callbacks` you added to the plugin's `order_return` graph no longer
  run. Listen to Symfony Workflow events instead, for example
  `workflow.return_status.completed.complete`. The plugin's own callbacks (change log entries,
  withdrawal notifications) are listeners in
  `Madcoders\SyliusRmaPlugin\Workflow\OrderReturnWorkflowSubscriber`.
- **`withdraw` from two places:** the `withdraw` transition is declared twice (from `draft` for
  the customer's instant withdrawal, from `withdrawal_request` for the admin approval), so a
  `workflow.return_status.completed.withdraw` listener sees both and can tell them apart by the
  transition's `from` place.
- **State machine adapter:** the graph exists only as a Symfony Workflow. If your app carried
  over `sylius_state_machine_abstraction.default_adapter: winzou_state_machine` (common after
  Sylius 1.13), map this graph explicitly:

  ```yaml
  sylius_state_machine_abstraction:
      graphs_to_adapters_mapping:
          return_status: symfony_workflow
  ```

## Templates: template events to Twig hooks

The plugin no longer uses `sylius_ui.events` or `sylius_template_event()`. Every extension
point is a Twig hook declared in `src/Resources/config/twig_hooks.yaml`, and templates use
Tabler/Bootstrap markup. See [ADR 0016](docs/adr-log/0016-twig-hooks-presentation.md).

| 1.x template event / block | 2.0 Twig hook |
| :--- | :--- |
| `sylius.admin.product.tab_details` block `madcoders_rma_non_returnable` | `sylius_admin.product.create.content.form.sections.general` and `sylius_admin.product.update.content.form.sections.general`, hookable `madcoders_rma_non_returnable` |
| `sylius.admin.order.show.summary` block `madcoders_rma_grace_periods` | `sylius_admin.order.show.content.sections#left`, hookable `madcoders_rma_grace_periods` |
| `sylius.shop.layout.footer` block `madcoders_rma_return_link` | `sylius_shop.base.footer.content`, hookable `madcoders_rma_return_link` |
| `madcoders_rma.admin.order_return.show.content` (header, breadcrumb, content blocks) | `sylius_admin.madcoders_rma_order_return.show` and its `.content`, `.content.header`, `.content.header.title_block` children |
| `madcoders_rma.admin.configuration.content` (header, breadcrumb, content blocks) | `sylius_admin.madcoders_rma_configuration.show` and its `.content`, `.content.header`, `.content.header.title_block` children |
| `madcoders_rma.shop.account.order_return.show.subcontent` (header, summary blocks) | `sylius_shop.madcoders_rma_account_return.show.content` (`breadcrumbs`, `menu`, `main`) and `.content.main` (`header`, `details`) |
| (no 1.x event) account return history page | `sylius_shop.madcoders_rma_account_return.index.content` and `.content.main` (`header`, `grid`) |

In the `dev` environment, the Twig Hooks panel of the Symfony profiler shows which hooks and
hookables a page rendered.

**Removed bridge events.** The 1.x `_legacySonataEvent` bridges are gone, so anything you hung
on these events no longer renders; move it to the matching hook above:
`sylius.admin.order_return.show.{before_header,after_header,after_breadcrumb}`,
`sylius.admin.order.show.after_content`,
`sylius.admin.configuration.{before_header,after_header,after_breadcrumb,after_content}`,
`madcoders_rma.shop.account.order_return.show.{after_content_header,after_summary}`.

**Template overrides.** Overrides under `templates/bundles/MadcodersSyliusRmaPlugin/` still
work by path, but SemanticUI markup must be rewritten for Tabler. These 1.x templates were
removed (their content moved into the page templates or into hookables), so an override of one
of them is no longer used:

- `Admin/Configuration/Show/_breadcrumb.html.twig`, `_header.html.twig`, `_headerWidget.html.twig`
- `Admin/Consent/_form.html.twig`, `Admin/Reason/_form.html.twig` (the default Sylius crud form is used)
- `Admin/Return/Show/_addressCustomerData.html.twig`, `_breadcrumb.html.twig`,
  `_customerConsent.html.twig`, `_customerData.html.twig`, `_customerNote.html.twig`,
  `_header.html.twig`, `_headerWidget.html.twig`, `Item/_info.html.twig`, `Item/_options.html.twig`
- `Return/Form/Item/_info.html.twig`, `Return/Form/Item/_options.html.twig`,
  `Return/Summary/Item/_info.html.twig`, `Return/Summary/Item/_options.html.twig`
- `Shop/Return/Account/Show/_addressCustomerData.html.twig`, `_customerConsent.html.twig`,
  `_customerData.html.twig`, `_customerNote.html.twig`, `_item.html.twig`

The shop return history grid now renders its state labels with
`Shop/Return/Label/State` instead of `Admin/Return/Label/State`, so an override of the admin
labels no longer changes the shop grid.

## Services you may have decorated or extended

- `OrderWithdrawalProcessor`, `ReturnController`, `WithdrawalController` and
  `AdminWithdrawalConfirmController` take `Sylius\Abstraction\StateMachine\StateMachineInterface`
  instead of `SM\Factory\FactoryInterface`.
- `AdminGracePeriodPanelController` takes the new `GracePeriodPanelViewBuilder` instead of the
  overview provider, form factory and router.
- The `*.twig_extension` wrapper services of the plugin's Twig extensions (for example
  `madcoders.sylius_rma_plugin.twig.rma_order_view_extension.twig_extension`) are removed; the
  extension classes are registered directly with the `twig.attribute_extension` tag.
- `OrderReturnItemInterface` extends `Sylius\Component\Resource\Model\ResourceInterface`.

## Behaviour changes

- **Return quantities:** Sylius 2 numbers orders without a leading `#`, which is how the plugin
  stores order numbers on returns. `MaxQtyCalculator` therefore now subtracts units already
  returned in earlier returns of the same order in every setup. Real 1.x installs that number
  orders with `SequentialOrderNumberGenerator` already behaved this way; only setups whose order
  numbers carried a `#` (for example Sylius 1.12 fixtures) allowed returning the same units twice.
- **Return address is optional:** a channel without a return address now accepts returns; the
  confirmation e-mail and the return form PDF leave the address out
  (`ReturnAddressConfigurator::findReturnAddressForReturnForm()` returns `null`).
- **Grace period panel:** rendered inline by the `madcoders_rma_grace_period_panel(order)` Twig
  function instead of a `render(controller())` sub-request.
- **Seasonal return deadlines (since 2.0.0-rc.3):** the admin CRUD uses the shared Sylius 2 crud
  templates, so the 1.x form template `Admin/SeasonalDeadline/_form.html.twig` does not exist on
  2.0. The order panel's last return day for a seasonal rule is the last moment a return is
  accepted, like the grace period days on this line (on 1.x a "days" rule shows the day before).
- **Admin route prefix:** the plugin's admin routes use the Sylius admin path
  (`/%sylius_admin.path_name%`, i.e. `SYLIUS_ADMIN_ROUTING_PATH_NAME`) instead of a fixed
  `/admin`. With the default `admin` path the URLs are unchanged; with a custom path they move
  under it, inside the admin firewall. Update hard-coded links to the plugin's admin pages.

# UPGRADE FROM 1.3.x TO 1.4.0

A minor release adding per-order grace periods and seasonal rules for return reason deadlines. See
[CHANGELOG.md](CHANGELOG.md) for details.

```bash
composer require madcoders/sylius-rma-plugin:^1.4
```

### Database

Run the new plugin migration:

```bash
php bin/console doctrine:migrations:migrate
```

`Version20261007000000` creates two tables:

- `madcoders_rma_order_return_reason_grace_period` - extra days granted on a return reason for one
  order (one row per order and reason);
- `madcoders_rma_order_return_reason_grace_period_log` - the audit history of grants, changes and
  revocations.

Both reference `sylius_order` with `ON DELETE CASCADE`. No existing data changes: orders without a
grace period behave exactly as before.

`Version20261130000000` (since 1.4.0-rc.3) creates the seasonal return deadline rules:

- `madcoders_rma_seasonal_return_deadline` - one row per rule;
- `madcoders_rma_seasonal_return_deadline_channels` and
  `madcoders_rma_seasonal_return_deadline_reasons` - the channels and return reasons of each rule,
  removed together with the rule, the channel or the reason.

No existing data changes: with no rule defined every order behaves exactly as before.

### Behaviour changes

- If your application replaced the return deadline checker (`ReturnDeadlineCheckerInterface`, service
  `madcoders.sylius_rma_plugin.services.reason.return_deadline_checker`), it keeps working unchanged
  but ignores grace periods. Implement `GraceAwareReturnDeadlineCheckerInterface` (it extends
  `ReturnDeadlineCheckerInterface` with `isWithinDeadlineWithGrace()`) for grace periods to apply.
- `ReturnReasonEligibilityChecker` takes an optional second constructor argument, the
  `ReturnReasonGracePeriodResolverInterface`. Code constructing it with the deadline checker only
  keeps working, without grace periods.
- Since 1.4.0-rc.3 `ReturnReasonEligibilityChecker` also takes optional third and fourth arguments,
  the `SeasonalReturnDeadlineResolverInterface` and the plugin `ClockInterface`. Without them
  seasonal rules are not applied. A replaced deadline checker keeps working, and seasonal rules
  still apply on top of it: they are checked only when the base deadline (plus grace) has passed.
- `OrderGracePeriodOverviewProvider` takes an optional fourth argument, the seasonal resolver, and
  `GracePeriodOverviewRow` has a new optional `seasonalRule` property.
- The admin menu "Return Manager" has a new "Seasonal return deadlines" entry
  (`madcoders_rma_admin_seasonal_return_deadline_index`).

---

# UPGRADE FROM 1.3.0 TO 1.3.1

A patch release with two admin bug fixes. See [CHANGELOG.md](CHANGELOG.md) for details.

### Database

Run the new plugin migration:

```bash
php bin/console doctrine:migrations:migrate
```

`Version20260914000000` makes `madcoders_rma_order_return_consent_translation.slug` nullable and
converts existing empty slugs to `NULL`. Its `down()` aborts when one locale has several consents
without a slug, since restoring `NOT NULL` would collide on the `(locale, slug)` unique index.

### Behaviour changes

- `OrderReturnConsentTranslation::getSlug()` and `OrderReturnConsent::getSlug()` now return `null`
  instead of `''` for a consent without a slug (the return type was already `?string`). Code that
  compares the slug with `''` should check for `null` (or use an empty check) instead.
- A return reason translation saved for a non-default locale now requires a slug, and a slug already
  used by another reason in the same locale is rejected on the slug field. A reason that already has
  such a translation saved with an empty slug must have that slug filled in the next time it is
  edited. A locale left completely empty stays optional.

---

# UPGRADE FROM 1.2.x TO 1.3.0

This section covers upgrading the plugin itself from `1.2.x` to `1.3.0`. See
[CHANGELOG.md](CHANGELOG.md) for the full list of changes.

### Platform requirements

- PHP `^8.2`
- Sylius `>=1.12,<1.14` (Sylius 1.13 is now supported)
- `twig/twig` `^3.21` (new explicit requirement)

### Composer

- `composer require madcoders/sylius-rma-plugin:^1.3`
- `knplabs/knp-snappy-bundle` is no longer required by the plugin. If your application does not
  use it elsewhere and it was registered in your app (for example by its Flex recipe: an entry in
  `config/bundles.php` and `config/packages/knp_snappy.yaml`), remove those so the kernel does not
  reference a bundle that is no longer installed.

### Database

Run the plugin migrations:

```bash
php bin/console doctrine:migrations:migrate
```

Four migrations ship in 1.3.0:

- `Version20260612000000` renames the stored return status `cancellation_request` to
  `withdrawal_request`. Update any application code, templates or state machine callbacks that
  reference `cancellation_request`.
- `Version20260615000000` adds `non_returnable` to `sylius_product` (default `0`). To use the
  feature, make your `Product` implement `NonReturnableProductInterface` and use
  `NonReturnableProductTrait` (see README).
- `Version20260621000000` adds `account_holder_name` and `bank_name` to
  `madcoders_rma_order_return`.
- `Version20260723000000` adds `field_type` to `madcoders_rma_order_return_consent` (default
  `external_page`, so existing consents are unchanged).

### Return-form PDF: wkhtmltopdf replaced by Gotenberg

If you enable `return_form_pdf_enabled`, the PDF is now rendered by a
[Gotenberg](https://gotenberg.dev/) instance over HTTP instead of a local wkhtmltopdf binary:

- run Gotenberg as its own service/container and set `GOTENBERG_URL` (or the `gotenberg_url` config
  key) to its base URL; the default is `http://127.0.0.1:3000`;
- the wkhtmltopdf binary is no longer used;
- rendering failures now raise `Madcoders\SyliusRmaPlugin\Services\Pdf\PdfGenerationException`.

See [ADR 0013](docs/adr-log/0013-gotenberg-pdf-generation.md).

### Twig extensions (BC break)

The seven `Madcoders\SyliusRmaPlugin\Twig\*` extension classes no longer extend
`Twig\Extension\AbstractExtension` or implement `getFunctions()`; they expose their functions via
`#[Twig\Attribute\AsTwigFunction]`. Twig function names are unchanged, so templates need no change.
Code that extends, decorates or type-hints these classes as `AbstractExtension` /
`ExtensionInterface` must be updated.

### Behaviour changes

- **Withdrawal form refund details**: the withdrawal form now follows
  `MADCODERS_RMA_REQUIRE_ADDITIONAL_INFORMATION` like the return form. It no longer always asks for
  a bank account number; set the variable to `true` to collect the account number, account holder
  name and bank name on both forms.
- **Auth-code rate limiting**: the code request and verification endpoints are rate limited per
  client IP and order number (backed by `cache.app`) and return HTTP 429 with `Retry-After` when the
  limit is exceeded. Set `MADCODERS_RMA_LIMIT_AUTH_ATTEMPTS=false` to disable it, for example when
  the application already has its own rate limiter.
- **Return-form e-mail recipient**: the return document is always sent to the order's customer; the
  e-mail address submitted on the return form is no longer used as the recipient.
- **Pre-shipment withdrawal**: not-yet-shipped orders are offered withdrawal instead of a return.
  Unpaid orders are withdrawn instantly (the Sylius order is cancelled); set
  `MADCODERS_RMA_ALLOW_UNPAID_WITHDRAWAL=false` to disable that.

### E-mail templates

All RMA e-mail templates were rewritten and now render through shared `_header` / `_footer` /
`_returnSummary` partials. If you override any plugin e-mail template under
`templates/bundles/MadcodersSyliusRmaPlugin/Email/`, re-check your overrides; for branding, prefer
overriding only `_header.html.twig` and `_footer.html.twig`.

### Translations

Every shipped locale (en, pl, de, fr, it, es, sv, da) now has full translation parity. If you
override plugin translation keys in your application, check them against the new catalogues.

---

# UPGRADE TO Sylius 1.12 (PHP 8.2 / Symfony 6.4)

This release moves the plugin to Sylius 1.12 on PHP 8.2 and Symfony 6.4.

### Platform requirements

- PHP `^8.2`
- Sylius `~1.12.0`
- Symfony `^6.4`

### Composer

- `composer require sylius/sylius:~1.12.0`
- The previous `conflict` on `api-platform/core` was removed (Sylius 1.12 requires it).
- The legacy admin API stack (`friendsofsymfony/oauth-server-bundle`,
  `SyliusAdminApiBundle`) is gone in 1.12; it has been removed from the plugin and its
  test application.
- Tooling was bumped: PHPStan `^2.0` (with `phpstan-baseline.neon`),
  `sylius-labs/coding-standard` `^4.0` (ECS config is now `ecs.php`).

### Code changes required by Symfony 6

- `Voter::supports()` / `voteOnAttribute()` now use typed signatures
  (`string $attribute, mixed $subject): bool`).
- `UserInterface::getUsername()` was replaced by `getUserIdentifier()`.
- The removed `session` service is replaced by `RequestStack`; services that need the
  session now inject `request_stack` and call `getSession()`.
- `AbstractController::getDoctrine()` was removed; controllers inject `ManagerRegistry`
  (the `doctrine` service) instead.

### Test application

The `tests/Application` skeleton was regenerated from Sylius-Standard 1.12 (new Kernel,
security config, `symfony/mailer` + `symfony/messenger`, Webpack Encore). A
`docker-compose.yml` provides MySQL 8 (host port 3307) and headless Chrome for the Behat
JavaScript suite. See `AGENTS.md` and `Makefile` for run commands.

#### Schema update

Run `(cd tests/Application && APP_ENV=test bin/console doctrine:schema:create)` (or
`doctrine:schema:update --force`) to (re)create the test application's database schema.

---

# Legacy Sylius PluginSkeleton upgrade notes

> The sections below are inherited from the Sylius PluginSkeleton and describe upgrading the
> **Sylius** version of the test application (Sylius 1.2 to 1.4). They do not refer to versions
> of this plugin; for upgrading the plugin see [UPGRADE FROM 1.2.x TO 1.3.0](#upgrade-from-12x-to-130).

# UPGRADE FROM `v1.3.X` TO `v1.4.0`

First step is upgrading Sylius with composer

- `composer require sylius/sylius:~1.4.0`

### Test application database

#### Migrations

If you provide migrations with your plugin, take a look at following changes:

* Change base `AbstractMigration` namespace to `Doctrine\Migrations\AbstractMigration`
* Add `: void` return types to both `up` and `down` functions

#### Schema update

If you don't use migrations, just run `(cd tests/Application && bin/console doctrine:schema:update --force)` to update the test application's database schema.

### Dotenv

* `composer require symfony/dotenv:^4.2 --dev`
* Follow [Symfony dotenv update guide](https://symfony.com/doc/current/configuration/dot-env-changes.html) to incorporate required changes in `.env` files structure. Remember - they should be done on `tests/Application/` level! Optionally, you can take a look at [corresponding PR](https://github.com/Sylius/PluginSkeleton/pull/156/) introducing these changes in **PluginSkeleton** (this PR also includes changes with Behat - see below)

Don't forget to clear the cache (`tests/Application/bin/console cache:clear`) to be 100% everything is loaded properly.

### Test application kernel

The kernel of the test application needs to be replaced with this [file](https://github.com/Sylius/PluginSkeleton/blob/1.4/tests/Application/Kernel.php).
The location of the kernel is: `tests/Application/Kernel.php` (replace the content with the content of the file above).
The container cleanup method is removed in the new version and keeping it will cause problems with for example the `TagAwareAdapter` which will call `commit()` on its pool from its destructor. If its pool is `TraceableAdapter` with pool `ArrayAdapter`, then the pool property of `TraceableAdapter` will be nullified before the destructor is executed and cause an error.

---

### Behat

If you're using Behat and want to be up-to-date with our configuration

* Update required extensions with `composer require friends-of-behat/symfony-extension:^2.0 friends-of-behat/page-object-extension:^0.3 --dev`
* Remove extensions that are not needed yet with `composer remove friends-of-behat/context-service-extension friends-of-behat/cross-container-extension friends-of-behat/service-container-extension --dev`
* Update your `behat.yml` - look at the diff [here](https://github.com/Sylius/Sylius-Standard/pull/322/files#diff-7bde54db60a6e933518d8b61b929edce)
* Add `SymfonyExtensionBundle` to your `tests/Application/config/bundles.php`:
    ```php
    return [
        //...
        FriendsOfBehat\SymfonyExtension\Bundle\FriendsOfBehatSymfonyExtensionBundle::class => ['test' => true, 'test_cached' => true],
    ];
    ```
* If you use our Travis CI configuration, follow [these changes](https://github.com/Sylius/PluginSkeleton/pull/156/files#diff-354f30a63fb0907d4ad57269548329e3) introduced in `.travis.yml` file
* Create `tests/Application/config/services_test.yaml` file with the following code and add these your own Behat services as well:
    ```yaml
    imports:
        - { resource: "../../../vendor/sylius/sylius/src/Sylius/Behat/Resources/config/services.xml" }
    ```
* Remove all `__symfony__` prefixes in your Behat services
* Remove all `<tag name="fob.context_service" />` tags from your Behat services
* Make your Behat services public by default with `<defaults public="true" />`
* Change `contexts_services ` in your suite definitions to `contexts`
* Take a look at [SymfonyExtension UPGRADE guide](https://github.com/FriendsOfBehat/SymfonyExtension/blob/master/UPGRADE-2.0.md) if you have any more problems

### Phpstan

* Fix the container XML path parameter in the `phpstan.neon` file as done [here](https://github.com/Sylius/PluginSkeleton/commit/37fa614dbbcf8eb31b89eaf202b4bd4d89a5c7b3)

# UPGRADE FROM `v1.2.X` TO `v1.4.0`

Firstly, check out the [PluginSkeleton 1.3 upgrade guide](https://github.com/Sylius/PluginSkeleton/blob/1.4/UPGRADE-1.3.md) to update Sylius version step by step.
To upgrade to Sylius 1.4 follow instructions from [the previous section](https://github.com/Sylius/PluginSkeleton/blob/1.4/UPGRADE-1.4.md#upgrade-from-v13x-to-v140) with following changes:

### Doctrine migrations

* Change namespaces of copied migrations to `Sylius\Migrations`

### Dotenv

* These changes are not required, but can be done as well, if you've changed application directory structure in `1.2.x` to `1.3` update

### Behat

* Add `\FriendsOfBehat\SymfonyExtension\Bundle\FriendsOfBehatSymfonyExtensionBundle()` to your bundles lists in `tests/Application/AppKernel.php` (preferably only in `test` environment)
* Import Sylius Behat services in `tests/Application/config/config_test.yml` and your own Behat services as well:
    ```yaml
    imports:
        - { resource: "../../../../vendor/sylius/sylius/src/Sylius/Behat/Resources/config/services.xml" }
    ```
* Specify test application's kernel path in `behat.yml`:
    ```yaml
     FriendsOfBehat\SymfonyExtension:
        kernel:
          class: AppKernel
          path: tests/Application/app/AppKernel.php
    ```


# UPGRADE FROM `v1.2.X` TO `v1.3.0`

## Application

* Run `composer require sylius/sylius:~1.3.0 --no-update`

* Add the following code in your `behat.yml(.dist)` file:

    ```yaml
    default:
        extensions:
            FriendsOfBehat\SymfonyExtension:
                env_file: ~  
    ```
    
* Incorporate changes from the following files into plugin's test application:

    * [`tests/Application/package.json`](https://github.com/Sylius/PluginSkeleton/blob/1.3/tests/Application/package.json) ([see diff](https://github.com/Sylius/PluginSkeleton/pull/134/files#diff-726e1353c14df7d91379c0dea6b30eef)) 
    * [`tests/Application/.babelrc`](https://github.com/Sylius/PluginSkeleton/blob/1.3/tests/Application/.babelrc) ([see diff](https://github.com/Sylius/PluginSkeleton/pull/134/files#diff-a2527d9d8ad55460b2272274762c9386))
    * [`tests/Application/.eslintrc.js`](https://github.com/Sylius/PluginSkeleton/blob/1.3/tests/Application/.eslintrc.js) ([see diff](https://github.com/Sylius/PluginSkeleton/pull/134/files#diff-396c8c412b119deaa7dd84ae28ae04ca))
     
* Update PHP and JS dependencies by running `composer update` and `(cd tests/Application && yarn upgrade)`

* Clear cache by running `(cd tests/Application && bin/console cache:clear)`

* Install assets by `(cd tests/Application && bin/console assets:install web)` and `(cd tests/Application && yarn build)`

* optionally, remove the build for PHP 7.1. in `.travis.yml`
