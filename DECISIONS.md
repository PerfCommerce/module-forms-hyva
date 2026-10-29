# Decisions: PerfCommerce_Forms

Assumptions and answered questions for this module. Newest milestone at the bottom.

## Planning (2026-10-29)
The plan was approved. Three questions were answered before approval; the open questions listed in the plan (HubSpot test portal,
reCAPTCHA keys, newsletter mapping, rate limit default, admin login) had no answers yet, so each uses the default the plan proposed.

Environment checked: Magento Open Source 2.4.9, PHP 8.3, Hyvä theme module + default theme 1.5.3, full page cache = Varnish,
MySQL message queue, developer mode, one store view (EUR only).

**Answered by the owner:**
- **pform and Modal's JS:** Modal's `js/modal.phtml` (and Hyvä's `page/js/modal.phtml`) register their Alpine component inside an
  `alpine:init` listener, so a modal loaded after Alpine started never initialises. Owner's choice: **work around it inside Forms**
  (D10); Modal is not changed.
- **Email sending:** email goes through Base's public `EmailSenderInterface`, so Base's "Send Asynchronously" setting decides between
  queue and synchronous sending ("send the email based on the settings defined for the sender"). Consequence: the delivery status of
  an email submission means "accepted by the mail sender"; mail server failures are logged by Base (`var/log/perfcommerce_email.log`).
- **"Store submissions = No":** the row is written first (the queue and retries need it) and deleted once delivery succeeds; failed
  rows are kept for Resend until retention removes them (D8).

| # | Topic | Decision |
|---|---|---|
| D1 | Fields storage | **JSON column** `perfcommerce_form.fields`, not a table. Fields and their options are always read and written with their form, never filtered, joined or referenced; options nest inside fields (a table design needs two child tables and a diff-save) and rendering would pay a query per form for nothing. Typed value objects (`Field`, `FieldOption`, `FieldList`) wrap it; `FieldValidator` checks names (`[a-z0-9_]{1,64}`, unique, not reserved), types, options, ranges, lengths, pattern, defaults. Same reasoning as Slider D1. |
| D2 | Submission payload | JSON `payload` = ordered list of `{name, label, type, value}`: a snapshot of the labels, so later form edits don't change history. Values are strings, or lists of strings for checkbox groups. Context in its own columns (store, customer, form ID + identifier/title snapshot, page URL/title, newsletter, currency). No IP or user agent is stored (GDPR); the rate limiter keeps only a hash in the cache, which expires. |
| D3 | Sanitising | UTF-8 checked, trimmed, control characters removed (newlines kept for text areas, CRLF normalised), max length (text 255, text area 5000, total payload 64 KB). Choice values must be configured option values. Unknown keys are dropped. HTML is **not** stripped: it is stored as typed and escaped on every output (admin, email `{{var}}`, CSV). HubSpot receives the text. |
| D4 | Currency field | `<input type="number" step="0.01" inputmode="decimal">` with the current currency's symbol as a prefix. Only forms with a currency field vary the block cache by currency. Server: plain decimal with at most 2 decimals, min/max; stored as a 2-decimal string plus the currency code from the request's currency context (never from the client). |
| D5 | Date field | Native `<input type="date">`; ISO `Y-m-d` validated strictly (round trip through `DateTimeImmutable`). min/max are ISO dates. Email/CSV show the store locale's date format; HubSpot gets the ISO date. |
| D6 | Rate limit | Default 5 submit attempts per IP per 10 minutes across all forms (config, 0 = off). Fixed window on Magento's cache (`CacheInterface`), its own tag (not the module cache type, so disabling the type or "Refresh" doesn't switch it off); no direct Redis (core's Backpressure only has a Redis logger). Magento's cache API has no atomic increment, so concurrent requests can slip through a little over the limit (documented). Order as in the spec: form key → reCAPTCHA → honeypot + rate limit → schema validation. A honeypot hit returns a fake success and stores nothing. |
| D7 | Delivery pipeline | The submission row is always written first (status `pending`). `Dispatcher` publishes `perfcommerce.forms.process` {submission_id} (own topic, Base's queue conventions: no connection attribute, `maxIdleTime=60`, `onlySpawnWhenMessageAvailable`). With `perfcommerce_forms/delivery/async` = No, or when publishing fails, it processes inline. `Processor`: newsletter → delivery (email through `EmailSenderInterface`; HubSpot over HTTP with in-process retries after 2 s and 10 s) → status `delivered`/`failed` + log. The shopper gets success as soon as the row is stored. |
| D8 | Store submissions = No | Owner's decision (above). |
| D9 | Per-store text | No per-store value table. Different text per store view = one form per store view with the same identifier; the store-specific form wins (Modal D14/D15). Identifier `^[a-z][a-z0-9_-]{0,127}$`, unique per store view (checked with `SELECT … FOR UPDATE`), `code-` reserved for M9. Consent/newsletter texts are store-view config. |
| D10 | pform | Only CMS pages (`cms_page_view`, `cms_index_index`), config switch (default on). A tiny inline script exits unless `pform` is in the query string, so the page HTML is identical with or without it. When present it fetches `GET /pcforms/form/modal/identifier/<id>/` (layout result, cacheable, tagged; 404 when unknown). The response holds Modal's inline dialog (`code-pcform-<identifier>`) and the page JS it needs inside `<template data-global=…>` elements; the loader runs the scripts whose global is missing, catching the `alpine:init` listeners they add and calling them itself, then opens the modal. |
| D11 | Display as modal | `Block\Form::toHtml()` renders its block-cached form HTML and wraps it in Modal's inline block outside the cache, so Modal registers its JS on every render (also on our cache hits). |
| D12 | Caching | Cache type `perfcommerce_forms`. Identities `perfcommerce_form_<id>`, `perfcommerce_form_<identifier>` (+ old identifier) and the generic `perfcommerce_form`, which a config save of `perfcommerce_forms` or `recaptcha_frontend` cleans (consent text and captcha markup are in the cached HTML). Key: store, theme, form, template (+ currency, D4). No form key, token, customer data or timestamps in the HTML; the success message comes with the submit response. No CMS block is rendered, so Base's `CleanCacheByEntityIdentities` isn't needed. |
| D13 | Prefill | Fields with "Allow Prefill" (never hidden/fixed fields): `?<name>=` first, then the `perfcommerce-forms` section fills fields still empty and untouched, matched by name (`firstname`, `lastname`, `email`, `telephone`), falling back to the first email/tel field. |
| D14 | Forms declared in code (M9) | The submit endpoint must read the definition, so `code-` forms are registered in `di.xml` (`CodeFormPool`), not in a template or layout argument. Same resolver, renderer, validators, submit and delivery; never saved, not block-cached; submissions keep `form_identifier` with `form_id` NULL. |
| D15 | Deleting a form | Keeps its submissions (`form_id` ON DELETE SET NULL, identifier/title snapshot); retention removes them. Resend needs the form and is refused when it's gone. |
| D16 | Dependencies | Hard (composer + sequence): Base, Modal, Hyvä theme module, Newsletter, Customer, Email, Cms, Store, Ui, Widget. reCAPTCHA modules are in composer `require` (compilation needs the code) but not in the sequence; used through proxies behind a module-enabled check. Page Builder as in Modal (composer only). |
| D17 | Milestones | The spec's seven, plus **M8 Page Builder content type** and **M9 forms declared in code** (owner's request, Modal M5/M7 and Slider M6/M7 patterns). M1 also ships the skeleton and the root Composer change. |
| D18 | Root composer | Only `"perfcommerce/module-forms": "^1.0@dev"` added to the root `require` (the path repository existed), via `composer require` in the container. |

## Milestone 1: research (installed sources) and admin form builder

### What the installed code offers
| Area | Installed (read from `vendor/`) | Gap → what Forms does |
|---|---|---|
| reCAPTCHA (Hyvä 1.5.3) | `Hyva\Theme\ViewModel\ReCaptcha`: `getInputHtml/getLegalNoticeHtml/getValidationJsHtml($formId)`; type from `recaptcha_frontend/type_for/<formId>` via core `IsCaptchaEnabledInterface` (only when `Magento_ReCaptchaUi` is enabled). v3 input = `<input type="hidden" data-recaptcha name="g-recaptcha-response">`. `recaptcha_base` (`js/script_loader.phtml`, `before.body.end`, every page with a key) loads `api.js?render=<v3 key>` on the first `focusin`/`input` in a form containing `[data-recaptcha]`; `window.forceLoadRecaptchaScript()`. The token script (`js/script_token.phtml`) assumes `$form.submit` / `this.submitForm`, and its v3 action is the parent block's layout name. | Use the view model for the input and legal notice; fetch the v3 token in our own submit handler (`grecaptcha.execute(key, {action: 'perfcommerce_forms'})`), because a layout-name action varies for widget blocks. |
| Core reCAPTCHA | Form keys are free strings: `CaptchaTypeResolver` reads `recaptcha_frontend/type_for/<key>` (website). Validation: `ValidationConfigResolverInterface::get($key)` + `ReCaptchaValidationApi\ValidatorInterface::isValid($token, $config)` (score threshold; no action/hostname check). `RequestHandler` assumes a form POST + redirect. | `system.xml` adds `type_for/perfcommerce_forms` ("Enable for PerfCommerce Forms", none / `recaptcha_v3`) to Magento's section; per-form switch on top. The server calls resolver + validator directly. |
| Form key on FPC pages | `hyva.getFormKey()` reads the `form_key` cookie (or generates and sets it); core `PageCache\Plugin\RegisterFormKeyFromCookie` copies it into the session. Cached HTML has no key. | JSON bodies aren't request params: the submit controller implements `CsrfAwareActionInterface`, reads `form_key` from the body and compares it with the session's in constant time. |
| Section data | Hyvä loads all sections from `customer/section/load` when `private_content_version` changes and dispatches `private-content-loaded`. Sources: `SectionPoolInterface` `sectionSourceMap`. Core `customer` section: fullname, firstname, websiteId. `sections.xml`: login/logout/createPost/editPost invalidate `*`. | Section `perfcommerce-forms` (firstname, lastname, email, telephone); `sections.xml` adds the address save/delete actions. Our POST bumps `private_content_version` like any POST. |
| Newsletter | `SubscriptionManagerInterface::subscribe($email, $storeId)` / `subscribeCustomer($customerId, $storeId)`; `newsletter/subscription/confirm` → "not active" + confirmation mail. Core's controller also checks `newsletter/general/active`, `allow_guest_subscribe` and that a guest email isn't another customer's. | Same guards in `Model\Newsletter\Subscriber`; customers subscribe their account, guests the form's email field; runs in the delivery job. |
| Base email | `EmailSenderInterface::send()` follows `perfcommerce_base/email/async`, never throws, logs. Template vars: scalars/arrays only; `{{for field in fields}}` works with arrays (core `ForDirective` + strict variable resolver). | Owner's decision above. |
| Nested dynamic rows | Product custom options: `dynamicRows` records with a collapsible fieldset and a nested `dynamicRows` grid. WYSIWYG = `formElement="wysiwyg"`. Sender = `Config\Source\Email\Identity` (same values as Base `SenderIdentity`). Template = `Config\Source\Email\Template` with `path` data (ID = path with `/` → `_`; the template must be declared, otherwise the label lookup throws). No system-config WYSIWYG field type in core. | See the notes below. |
| Rate limiting | Only `Framework\App\Backpressure` (sliding window) with a Redis-only logger. | Own cache-based limiter (D6). |
| CSV export / cron | `<exportButton/>` → `mui/export/gridToCsv` (`ConvertToCsv`; column `prepareDataSource` isn't applied). `etc/crontab.xml` jobs. | Grid collection exposes a plain-text payload column; retention via cron + command (M7). |

### Milestone 1 notes
- **Static helpers became services.** PHPCS (Magento2) warns about static methods ("can't be intercepted"), so parsing lives in
  `Model\Form\FieldListSerializer` (rows/JSON → `FieldList`) and the format checks in `Model\Form\ValueFormat` / `EmailList`, all
  injected. `Field`, `FieldOption` and `FieldList` are plain immutable value objects (constructor + `toArray()`). `Model\Form` gets the
  serializer injected; `FormRepository::save()` normalises the fields to JSON (positions renumbered) before validating.
- **Redirect URLs** are checked with a regular expression instead of `parse_url()` (discouraged by PHPCS): a store path starting with
  a single `/` (not `//` or `/\`), or `http(s)://host…`; no whitespace, quotes or angle brackets.
- **Admin pattern** (field validation) is compiled as `\x01^(?:pattern)$\x01u`, so admins write no delimiters or anchors, alternations
  are grouped, and `~#/` need no escaping. Compile errors are caught with a temporary error handler (no `@`).
- **Schema:** `redirect_url` and `page_url` are `text` (declarative schema caps varchar at 1024).
- **Enums** implement Modal's `Api\Data\LabeledEnumInterface`, so Modal's `Model\Source\EnumOptions` serves their option sources (virtual
  types in `etc/di.xml`); the modal position/width selects use Modal's own `Position`/`Width` sources.
- **Form builder UI:** fields = collapsible dynamic rows with drag and drop (record component `field-record.js`: header
  "Label (name) * · Type", options grid only for dropdown/radio/checkbox group, new rows open); each row has a Validation group and a
  nested options grid (label, value, drag order). Settings that depend on another value use `switcherConfig` (success type, display as
  modal, delivery method, reply-to mode). "Reply-To Field" is a select of the email fields being edited
  (`reply-to-field.js`, refreshed by the rows when a name/type/label changes or a row is deleted). `fields_posted` tells "all fields
  removed" from "not posted" (Slider M2). A new form starts with name, email and message fields.
- **Save** clears settings that don't apply (redirect vs. message, email vs. HubSpot, reply-to address vs. field), so stale values are
  neither validated nor stored.
- **System config:** consent and newsletter texts are `type="editor"` fields with `Block\Adminhtml\System\Config\Editor` (enables the
  WYSIWYG editor without widgets, variables or images).
- **Email template** `perfcommerce_forms_email_template` (default, lists every field via `{{for field in fields}}`) is already declared,
  because the admin template select needs it.
- **DoD:** setup:upgrade, di:compile, PHPStan level 6 (incl. tests) clean, PHPCS 0 errors (remaining warnings: XML line length),
  unit 84 and integration 25 tests green (the unit run exits non-zero only for the known Allure runner warning). No storefront code
  yet, so the Tailwind step has nothing to build.
- **Not verified in a browser yet:** the admin form builder was checked by integration tests (grid and form render, starter fields,
  field rows with options, save/validation/refill) but not clicked through; that needs the admin login (asked for later, together
  with the other admin checks).
