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

## Milestone 2: storefront rendering, client validation, widget
- **Rendering path:** `Block\Form` (Base `AbstractCachedBlock`) renders every form: layout XML (`identifier` or `form_id`), the
  view model `ViewModel\Form::render($identifierOrId)` and the CMS widget "PerfCommerce Form" (`Block\Widget\Form`, parameter
  `form_id`, options from `Model\Source\FormOptions`). `Model\Form\FormResolver` holds the visibility rules (active, store view
  or "all"; the store-specific form wins). A form renders once per page (`Model\Form\RenderRegistry`, as Modal D13), because its
  element IDs are derived from the identifier (`pcf-<identifier>-<field>`) so cached HTML is the same on every page.
- **Display as modal (D11):** `toHtml()` renders the cached form HTML, then creates PerfCommerce Modal's `Block\Modal` with the
  `inline` settings (`code-pcform-<identifier>`, title, position, width, trigger label, `html`), outside the block cache. Modal
  therefore registers its page JS on every render, also when the form HTML is a cache hit. `inline_only` (for the pform endpoint,
  M6) skips the wrapper. `ViewModel\Form::getTriggerAttributes()` delegates to Modal's view model.
- **Identities:** `perfcommerce_form_<id>`, `perfcommerce_form_<identifier>` and the generic `perfcommerce_form` (D12); a block that asks
  for a missing identifier still returns `perfcommerce_form_<identifier>`. The cache key varies by currency only for forms with a
  currency field (`isCacheVaryByCurrency()`).
- **Config changes:** `Observer\CleanFormsCacheOnConfigChange` (adminhtml `admin_system_config_changed_section_perfcommerce_forms` and
  `…_recaptcha_frontend`) cleans the generic tag in the app cache and dispatches `clean_cache_by_tags` with `Model\Cache\FormsTag`, so
  FPC/Varnish purge every page with a form. Proven in M7's cache tests.
- **Markup:** Hyvä theme conventions (`field`, `field-label`, `form-input`, `form-select`, `input-group` + `form-input-addon` for the
  currency symbol, native checkbox/radio styles), a two-column grid from `sm` for half-width fields; radio and checkbox groups are
  `<fieldset>`/`<legend>`. Every field has an error element (`data-pc-error`) referenced by `aria-describedby`. Constraint
  attributes (`required`, `maxlength`, `min`, `step`, `inputmode`, `autocomplete`) are hints for browsers and autofill only; the form
  has `novalidate`, the component and the server validate. Fixed fields: consent (required, label from config through the CMS block
  filter), optional newsletter, informational `store_id`, honeypot `pc_website` (off screen, `aria-hidden`, `tabindex=-1`,
  `autocomplete=off`). With reCAPTCHA on, an empty `g-recaptcha-response` input with `data-recaptcha` (so Hyvä's loader fetches
  Google's script on the first interaction) and the theme's legal notice template.
- **Component (`js/forms.phtml`, page JS dependency):** one `pcForm` Alpine component per form, started by Hyvä's
  `x-defer="intersect"` (inside a modal: when it opens). Client validation mirrors the server rules (required, email, phone, decimal,
  ≤2 decimals for currency, real ISO dates, min/max, length in code points, the admin pattern compiled with the `u` flag, option
  values); after a first submit attempt each field is re-checked on change/blur. Errors set `aria-invalid`, the status region
  (`role="alert"`) summarises, focus moves to the first invalid field. Submit: reCAPTCHA v3 token (waits for Hyvä's loader or loads
  `api.js?render=<key>` itself), `hyva.getFormKey()`, `hubspotutk` cookie, page URL/title, one JSON `fetch`. The spinner only spins
  with `motion-safe`. The script is late-safe (registers immediately when Alpine already runs) and guarded by `window.pcForms`.
- **Captcha checks:** `Model\Security\CaptchaVerifier` (form switch + `Magento_ReCaptchaUi` enabled + `type_for/perfcommerce_forms` =
  `recaptcha_v3` + core `IsCaptchaEnabledInterface`, i.e. keys present). The core services are generated proxies in `di.xml`.
- **Tailwind:** `Observer\RegisterModuleForHyvaConfig` (`hyva_config_generate_before`) adds `packages/perfcommerce/module-forms`;
  the build picked up the module's classes (`sm:col-span-1`, `-left-[9999px]`, `motion-safe:animate-spin`). No module CSS file was
  needed.
- **Verified (headless Chromium, demo page `pc-forms-demo`):** homepage has no form JS; the demo page has the component script once;
  an empty submit shows "required" errors on the five required fields and consent, the status summary, focus on the first field and
  `aria-invalid`; wrong values show the email, phone, currency decimals, min, date max, pattern and min length messages; valid values
  pass client validation and POST (404 until M3, the only console entry); the modal form opens from its "Request a callback" button in
  a right drawer and its component starts on open. Screenshot checked (two-column layout, currency symbol, groups, fixed fields).
- **Demo data:** forms `pc-forms-demo-contact` (all field types, newsletter, reply-to = email field) and `pc-forms-demo-modal` (display as
  modal, right drawer, trigger "Request a callback"); CMS pages `pc-forms-demo` (both widgets) and `pc-forms-demo-empty` (no form, for
  the pform check in M6).
- **Tests:** unit 87 (+ `FieldRendererTest`), integration 33 (+ `Block\FormTest`: all field types and fixed fields, no form key or
  token in the HTML, component config, identities and page JS, consent from config with directives, inactive/unknown (identifier
  tag kept), once per page, modal wrapper with trigger and Modal's page JS, `inline_only`, view model, widget directive, currency
  symbol).

## Milestone 3: submit endpoint (validation, reCAPTCHA, honeypot, rate limit, storage)
- **Endpoint:** `POST /pcforms/submit` (`Controller\Submit\Index`, `HttpPostActionInterface` + `CsrfAwareActionInterface`), JSON body
  (max 128 KB, must be a JSON object), JSON answer with `Cache-Control: no-store` and `X-Robots-Tag: noindex`. Codes: 200 success
  (`title` + filtered `message`, or `redirect`), 400 unreadable/storage error, 403 form key or reCAPTCHA, 404 unknown/inactive form
  (or another store view's), 422 validation (`errors` per field + summary), 429 rate limit.
- **Form key:** checked in `validateForCsrf()` from the JSON body (`Model\Security\FormKeyChecker`, constant time against the session
  key). The CSRF exception carries the JSON **result** (not a separate response object), so the front controller renders it into the
  app response — a response object of our own was ignored by the integration framework, and the result works in both. No session
  error message is added (it would show on the next page). Live: a POST without a key answers `403 {"success":false,…}`.
- **Order (spec):** form → reCAPTCHA (only when enabled for the form; `CaptchaVerifier::verify()` through core's validation config and
  validator; failures logged with Google's error codes) → honeypot (fake success, nothing stored, logged at info) → rate limit →
  `Model\Submission\PayloadValidator` → store as `pending`.
- **Server validation (D3):** values must be an object; unknown keys dropped; a text field given an array/object or invalid UTF-8 is
  rejected; `ValueSanitizer` (CRLF → LF, control characters removed, newlines only for text areas, at most two blank lines, trim);
  required; length in code points against the field's effective maximum (255 / 5000); email (Magento's `EmailAddress` validator for
  email fields and the email format), phone format, pattern; numbers and currency as plain decimals (currency ≤ 2 decimals, stored as
  `0.00`); real ISO dates; min/max; select/radio values must be options; checkbox groups a list of option values (stored in option
  order); single checkboxes become `'1'`/`''`; consent must be `true`; total payload ≤ 64 KB.
- **Context (`RequestContextBuilder`):** store view, customer (session, only when logged in), currency code from the request; posted
  `store_id` ignored (test proves 99 → 1); page URL kept only if it is an http(s) URL ≤ 2048 chars, title cut to 255, `hutk` only if
  32 hex chars. The client IP is only used for the rate limit.
- **Rate limit and proxies:** `RemoteAddress` reads `X-Forwarded-For` (configured in `app/etc/di.xml`) and, without `trustedProxies`,
  takes the **first** address, which a client can set. Behind Varnish/a load balancer, configure `trustedProxies` for
  `Magento\Framework\HTTP\PhpEnvironment\RemoteAddress` so the limit can't be dodged (README). Not changed here (instance-wide config).
- **Storage:** `Model\Submission` (JSON `payload` and `delivery_log`), repository with `deleteOlderThan()` (batched deletes on the
  `created_at` index, used by M7). Newsletter flag only when the form shows the checkbox and the body sends `true`.
- **Verified live (headless Chromium on `pc-forms-demo`):** a UI submit replaces the form with the success panel and focuses it; the
  stored row has store 1, currency EUR, page URL/title, the newsletter flag, `"99.90"` for 99.9 and the group value in option order.
  Tampered requests sent from the page with its real form key: extra field `is_admin` dropped and `store_id: 99` ignored (stored);
  missing required → 422 at `email`; wrong types (array for text, unknown option, 3 decimals, "ten", 2026-02-30, unknown group value)
  → 422 at each field; no consent → 422; honeypot → 200 and no row; unknown form → 404; bad form key → 403.
- **Test notes:** core's `FrontController` validates a request only once per instance and the instance is shared between dispatches
  in a test process, so `Controller\Submit\IndexTest` drops it (and `RemoteAddress`, which memoises the address) per request. Rate limit
  entries outlive the DB rollback, so every test uses its own random client address.
- **Tests:** unit 115 (+ `ValueSanitizerTest`, `PayloadValidatorTest` (19 invalid cases), `RateLimiterTest` (window, per address, hashed
  key with its own tag and expiry, 0 = off)); integration 44 (+ `Controller\Submit\IndexTest`: stored submission and answer, form key
  403, field errors, 404s, honeypot, 429 after the configured count, reCAPTCHA rejected/accepted (stubbed verifier), not verified when off
  for the form, redirect URL, non-object body, customer link).

## Milestone 4: email delivery (Base sender, async)
- **Pipeline (D7):** `SubmitService` stores the submission, then `Model\Delivery\Dispatcher` publishes `{"submission_id": N}` to
  `perfcommerce.forms.process` (async, default) or calls the `Processor` right away (sync, or when publishing throws — logged as a
  warning, Base M3's fallback). The dispatcher never throws, so the shopper's answer doesn't depend on delivery.
- **Queue:** `communication.xml` / `queue_publisher.xml` / `queue_topology.xml` / `queue_consumer.xml` like Base: topic and queue
  `perfcommerce.forms.process`, exchange `magento`, string payload, no `connection` attribute, `maxIdleTime=60`,
  `onlySpawnWhenMessageAvailable=1`. `setup:upgrade` created the MySQL queue row.
- **`Model\Delivery\Processor`** (used by the consumer, the sync path and Resend in M7): loads the current form (`Model\Form\FormLoader`;
  a deleted form fails the delivery, D15), runs the **steps** (`Model\Delivery\Step\StepInterface`, di.xml list; M6 adds the newsletter
  sign-up; a failing step is logged in the submission and doesn't stop delivery; Resend skips steps), calls the delivery for the
  submission's method (`DeliveryPool`, di.xml), then records the attempt (`attempts`, `delivery_log`), sets `delivered`/`failed` and
  `delivered_at`, and deletes a delivered submission of a form with "Store Submissions" = No (D8). Retryable failures are retried after
  2 s and 10 s **only from the consumer** (`allowRetries`), never in a web request. An exception from a delivery becomes a failed,
  non-retryable result. It never throws.
- **`Model\Delivery\Consumer`:** malformed message or missing submission → logged and acknowledged; otherwise processes with retries
  inside `State::emulateAreaCode('frontend')` (Base's consumer does the same for sync email rendering).
- **`Model\Delivery\Email\EmailDelivery`:** owner's decision — Base `EmailSenderInterface` (so Base's async/sync setting applies): store
  view of the submission, the form's template and sender identity, recipients/CC/BCC from the form (invalid addresses skipped; none
  valid → failed), reply-to = fixed address or the submitter's email field (only when it holds a valid address). The log message says
  whether Base queued it or handed it to the mail server. Values are formatted inside a store emulation (locale, translations) that ends
  before `send()`, because the email template starts its own emulation, which doesn't nest (Base M2).
- **Template variables (`TemplateVariables`):** `form.{title,identifier}`, `fields[] {name,label,value,text}`,
  `submission.{id,created_at,page_url,page_title,newsletter,customer}`. Readable values (`ValueFormatter`): option labels from the
  current definition (the stored value when the option is gone), Yes/No for checkboxes, dates `IntlDateFormatter` MEDIUM and amounts
  `NumberFormatter` with the submission's currency, both in the store locale.
- **Found while verifying: Magento's `{{for}}` loop outputs variables unescaped and ignores modifiers.** Checked with the email filter:
  `{{var x.value}}` outside a loop escapes `<c>`, but inside `{{for f in fields}}` `{{var f.value}}` printed `<c>` raw and
  `{{var f.value|escape|nl2br}}` / `|raw` printed nothing. The first email therefore had empty values. Since submitted values are
  untrusted, `label` and `value` are HTML-escaped in PHP (`value` with `<br>` for line breaks) and the template prints them plainly;
  `text` keeps the unescaped value for plain-text templates. The template documents this in a `{{* … *}}` comment.
- **Verified by hand (no cron):** a submission through the demo page was `pending` with one message in `perfcommerce.forms.process`;
  `bin/magento queue:consumers:start perfcommerce.forms.process --max-messages=1` marked it `delivered` ("Email queued by the
  PerfCommerce email sender.") and `queue:consumers:start perfcommerce.email.send --max-messages=1` delivered it to mailcatcher:
  subject "New submission: Contact us (demo)", From the store's general identity, To the form's recipient, Reply-To the submitter;
  Topic "Support", Budget "€1,234.50", date "Dec 1, 2026", Interests "Events, Offers", checkbox "Yes", the message with `<br>` and its
  `<two> & "three"` escaped.
- **Test notes:** a class-level `#[Config]` attribute isn't applied by the integration framework; put it on the test methods. Base's
  sender classes are rebuilt per test with a stubbed `TransportBuilderFactory` returning the framework's `TransportBuilderMock` (Base
  M3). The sandbox was reinstalled so MysqlMq created our queue.
- **Tests:** unit 127 (+ `ValueFormatterTest`, `ProcessorTest` (delivered/saved, deleted when not stored, failed kept, retries only when
  allowed and bounded, steps and their failures, Resend skips steps, missing form, unknown method, exception), `DispatcherTest` (async
  publish, sync, broken queue fallback)); integration 47 (+ `Model\Delivery\EmailDeliveryTest`: inline email with To/CC/Reply-To, subject,
  escaped values, option label and line breaks; async queue + consumer; not stored → deleted after delivery).

## Milestone 5: HubSpot delivery (ready for credentials)
- **Server-side only** (spec): `Model\Delivery\HubSpot\HubSpotDelivery`, registered as `hubspot` in the `DeliveryPool`, runs after our
  validation and reCAPTCHA, from the queue consumer (or inline). The browser never talks to HubSpot.
- **Client:** `Model\Delivery\HubSpot\Client` POSTs JSON to `https://api.hsforms.com/submissions/v3/integration/submit/{portalId}/{formGuid}`
  (the unauthenticated "integration" endpoint: no secret involved; the portal ID is website config, the GUID is per form) with
  Magento's Curl client, 10 s timeout (di argument). Transport errors become status 0.
- **Body (`PayloadBuilder`):** `fields` = one contact property (`objectTypeId` `0-1`) per non-empty field, named like the form field
  (the admin notice asks for HubSpot internal property names); checkbox groups `a;b`, checkboxes `true`/`false`, dates `YYYY-MM-DD`,
  currency as the stored `0.00` string; the configured newsletter property gets `true`/`false`. `context` = `hutk` (the `hubspotutk`
  cookie posted by the form), `pageUri`, `pageName` — no IP address (never stored, D2). `legalConsentOptions.consent` =
  `consentToProcess: true` with the store view's consent text as plain text (tags and CMS directives removed) and, when
  `hubspot/subscription_type_id` is set, the newsletter as a `communications` entry. `submittedAt` = the submission time in ms.
- **Outcomes:** 2xx delivered; 4xx (except 429) failed with HubSpot's `errors[].message` (or `message`), not retried; 429, 5xx and
  network errors retryable (the consumer retries after 2 s and 10 s). Missing portal ID or GUID → failed without a request.
- **Config read at store scope** (`Config::getHubspotPortalId($storeId)`), so the website value applies to its store views. The
  integration test sets it at store scope because the test framework's mutable config doesn't let store reads inherit a website value.
- **Verified without credentials:** a submission of the demo form `pc-forms-demo-hubspot` (placeholder GUID
  `00000000-0000-0000-0000-000000000000`) was accepted for the shopper, and the consumer marked it `failed` with "The HubSpot portal
  ID is not configured for this website." The live check against a test portal is **pending credentials** (open question 1): set
  `bin/magento config:set --scope=websites --scope-code=base perfcommerce_forms/hubspot/portal_id <id>` and the form's GUID in the
  admin (or tell me the GUID), then resend submission 7 (M7) or submit again.
- **Test isolation:** the shared `DeliveryPool` keeps the delivery instances (and their dependencies) of earlier tests; delivery tests
  drop it with the deliveries.
- **Tests:** unit 136 (+ `PayloadBuilderTest`, `HubSpotDeliveryTest`: request, 400/404 not retryable with HubSpot's message, 429/503/
  timeout retryable, missing portal/GUID); integration 49 (+ `Model\Delivery\HubSpotDeliveryTest` with a stubbed client: payload with
  email, newsletter property, hutk and consent, status delivered; a 400 marks the submission failed with HubSpot's message).
- **Demo data:** form `pc-forms-demo-hubspot` (ID 3, HubSpot, placeholder GUID).

## Milestone 6: newsletter, prefill, ?pform= opening
- **Newsletter (`Model\Newsletter\Subscriber`, a delivery step):** only when the box was ticked (and shown). Core's rules: newsletter
  enabled for the store view; a logged-in customer subscribes their account (`subscribeCustomer`); a guest needs "Allow Guest
  Subscription", the first valid email field value is used, and if it belongs to a customer account of the website that account is
  subscribed (as core's controller does). `SubscriptionManagerInterface` applies "Need to Confirm"; the delivery log notes
  "subscribed" or "waiting for the confirmation email" (no email address in the log). Live: a guest submission ended with
  "Newsletter: guest subscribed." and a `newsletter_subscriber` row with status 1.
- **Section `perfcommerce-forms` (`CustomerData\FormsSection`):** firstname, lastname, email and the default billing address's
  telephone; empty for guests. Registered in frontend `di.xml`; `sections.xml` reloads it after address save/delete (login, logout and
  account edits already reload every section).
- **Prefill (`js/forms.phtml`, D13):** fields with "Allow Prefill" and not hidden. `?<name>=` first (choices only take existing option
  values; checkbox groups accept comma-separated values), then the section into fields that are still empty and untouched
  (`input` events mark a field touched), matched by name, otherwise the first email / tel field. The page script keeps the latest
  section data (from `private-content-loaded`, or Hyvä's `mage-cache-storage` for a form that starts later or is loaded by
  ?pform=).
- **?pform= (D10):** `Block\PformLoader` in `before.body.end` on `cms_page_view` and `cms_index_index` (also Magento's CMS 404 page,
  which is a CMS page; not on product or account pages — checked live). It carries the generic `perfcommerce_form` tag, so saving the
  Forms config (which can switch it off) purges CMS pages. The script exits without a valid `pform`; otherwise, after
  `alpine:initialized`, it opens the form's modal if the page has it, scrolls to the form if it is inline on the page, or fetches
  `GET /pcforms/form/modal/identifier/<id>/` (`Controller\Form\Modal`, layout handle `pcforms_form_modal`, 404 for bad/unknown/inactive
  identifiers). `Block\Form\ModalFragment` renders the form (`inline_only`) inside Modal's inline block **without** the trigger button,
  then each page script the rendered blocks declared (`hyva_js_template_dependencies`, plus Hyvä's registry) in a
  `<template data-pc-forms-dep data-global="…">` (globals in `di.xml`: `hyva.modal`, `pcModal`, `pcForms`). The loader runs only the
  scripts whose global is missing, intercepting `window.addEventListener` for `alpine:init`/`alpine:initialized` meanwhile and calling
  those listeners itself, then inserts the dialog and opens it after `Alpine.nextTick`.
- **Why read the blocks' declared dependencies:** Hyvä's `RegisterPageJsDependencies` observer only runs under a Hyvä theme; the
  integration sandbox's frontend theme isn't one, so the fragment would have been empty there. The test also switches the design to
  `Hyva/default`, because Hyvä only injects `$hyvaCsp` into templates then (its modal script uses it). Our own scripts get `HyvaCsp`
  through `$viewModels` instead of `$hyvaCsp`, so they render under any theme.
- **Verified live (headless Chromium):** `pc-forms-demo-empty` (no form, no modal) has the loader but no modal/forms JS;
  `?pform=pc-forms-demo-contact&firstname=Max&topic=press` loads the fragment, defines `pcModal`/`pcForms`/`hyva.modal`, opens the
  dialog with focus inside, prefills "Max" and "Press" from the URL, and the late-loaded form submits ("Thank you!"); on
  `pc-forms-demo?pform=pc-forms-demo-modal` the existing modal opens without a request; console empty. Varnish serves the fragment and
  the page with and without the parameter as HITs; the page HTML with and without `?pform=` differs only in core's per-entry form key
  and section `data_id` (cache entries rendered at different times). Logged in as the demo customer: first/last name, email and phone
  are prefilled, and the form HTML in the page response is byte-identical to the guest's (no customer data in it).
- **FPC note (README):** Magento's VCL keeps unknown query parameters in the cache key, so each `?pform=` URL is its own (identical)
  cache entry. To share the plain page's entry, add `pform` to the parameters the VCL strips.
- **Demo data:** customer `pc-forms-demo-customer@example.com` (ID 1, billing phone +49 30 5550100; throwaway password, only in the
  session scratchpad), newsletter subscriber `pc-forms-demo-newsletter@example.com`.
- **Tests:** unit 142 (+ `Model\Newsletter\SubscriberTest`: no box, guest, double opt-in note, customer account, guest email of an
  account, disabled/guest not allowed/no email); integration 55 (+ `Controller\Form\ModalTest`: dialog without trigger, the three script
  templates, public cache header, noindex, tags; 404s; `Block\PformLoaderTest`: endpoint, generic tag, switched off;
  `CustomerData\FormsSectionTest`: guest empty, customer details with the billing phone).

## Milestone 7: submissions grid, resend, export, retention; cache proof tests
- **ACL:** `PerfCommerce_Forms::submissions` (grid and view) with children `::submissions_resend` and `::submissions_delete`; menu
  PerfCommerce → Form Submissions (31).
- **Grid (`perfcommerce_forms_submission_listing`):** ID, submitted (date range, newest first — the `created_at` index), form title and
  identifier (text filters; the identifier survives form deletion), store view (filter + core store column), delivery status, method,
  newsletter, customer ID, values, page, attempts; row action View; mass actions Resend and Delete; core export button (CSV/XML).
  The grid collection (registered globally, main table/resource model as di arguments) adds `payload_text` ("Label: value" lines),
  because the export doesn't run column renderers; the grid escapes it, the CSV quotes it.
- **Payload viewer (`submission/view`):** readable values (`ValueFormatter`, current option labels when the form still exists), all
  escaped (line breaks as `<br>`), form (link, or "deleted"), time, store view, customer link or Guest, newsletter, page, delivery,
  and the delivery log. Resend and Delete are small POST forms with the form key, shown only with their ACL resource; the delete
  confirmation uses `$secureRenderer` (no inline handler).
- **Resend** (single and mass) = `Processor::process($submission, false, false)`: right away, no retries, no newsletter step (it ran
  on submit), with the form's **current** settings. A submission whose form was deleted fails with "The form no longer exists." and is
  kept (`form_id` NULL, D15). A resent submission of a form that doesn't store submissions is deleted after delivery (D8); the page then
  returns to the grid.
- **Retention:** `Model\Retention\Purger` (days from config, 0 = keep) → `SubmissionRepository::deleteOlderThan()` (batches of 1000 on
  the `created_at` index); `etc/crontab.xml` job `perfcommerce_forms_purge_submissions` at 03:30 (`Cron\PurgeSubmissions`, logs the
  count); `bin/magento perfcommerce:forms:purge-submissions [--days=N]`. No cron in the container: verified by hand with two
  back-dated rows (400 and 30 days): the default (365) deleted one, `--days=20` the other, `--days=x` is refused, `--days=0` deletes
  nothing.
- **Cache proof (`Block\FormCacheTest`, CLAUDE.md §6):** saving a form cleans its block cache entry and purges its pages while another
  form's entry and page stay; deleting cleans; creating a missing form purges pages that asked for its identifier; the config-change
  observer cleans every form and its pages; Refresh of `perfcommerce_forms` cleans the entries and disabling it stops block caching;
  only forms with a currency field vary by currency (never by customer group); a modal form registers Modal's page JS also when its
  HTML is a block cache hit (D11). **Mutation checks:** without the generic `perfcommerce_form` identity the config test fails; with
  core `AbstractModel` instead of Base's `AbstractCachedModel` "other forms stay cached" fails (the generic tag collides with the cache
  type tag, Base's 2026-10-19 note). Both restored.
- **Test notes:** one admin dispatch per test (a second POST in the same test didn't run reliably with the shared front controller,
  M3); a 30-day retention test date must not cross a short month (June 30 − 30 days is May 31).
- **Not verified in a browser yet:** grid, filters, export download and the view page were covered by integration tests (grid renders,
  collection text and order, view escaping and ACL, resend/mass resend/mass delete) but not clicked through; that needs the admin login.
- **Tests:** unit 142; integration 79 (+ submission `IndexTest`, `ViewTest`, `ResendTest`, `Model\Retention\PurgerTest`,
  `Block\FormCacheTest`).

## Milestone 8: Page Builder content type (owner's request, D17)
- **Content type `pc_form`** "PerfCommerce Form" in the **Add Content** section (next to Modal's), icon `icon-pagebuilder-widgets`,
  allowed in root/row/column/tab item, no children, one "Default" appearance; the element keeps Page Builder's show/hide,
  margins/padding and CSS classes. Form `pagebuilder_pc_form_form` (extends `pagebuilder_base_form`) with one select, Form
  (`Model\Source\FormOptions`); its layout handle `pagebuilder_pc_form_form.xml` exists (Modal M5: without it the edit panel spins).
- **Master format = the widget directive** `{{widget type="PerfCommerce\Forms\Block\Widget\Form" form_id="…"}}` (mass converter,
  nothing until a form is chosen). The only parameter is a numeric ID, so the core directive encoding is kept (Slider M6). Storefront
  rendering, caching, modal display and page tags are exactly the widget's.
- **Stage preview:** "Form: Title (identifier)" and "N field(s), Email|HubSpot, inline|modal" (+ "(disabled)"), from
  `additional_data.formConfig.options` (`Model\PageBuilder\FormOptionsProvider`, nested in an array item, Modal M5). A deleted form
  shows "This form no longer exists."
- **Dependency:** `magento/module-page-builder` was already in composer `require` (M1); no `module.xml` sequence, as Modal/Slider.
- **JS style:** the constructors are function expressions (`var Preview = function () {…};`), which PHPCS's JS rules accept.
- **Verified:** demo CMS page `pc-forms-demo-pagebuilder` (ID 12) stores a row with a `pc_form` element for `pc-forms-demo-contact`;
  the storefront renders it inside `data-content-type="pc_form"`. **Not verified yet:** the admin stage (panel entry, preview, edit
  form) needs the admin login; dragging a new element can't be driven by synthetic events (Modal M5) and needs a manual check.
- **Tests:** integration 82 (+ `PageBuilder\ContentTypeTest`: registered with form, section and provider; preview options with label,
  field count, delivery, display and disabled; the stored master format renders the form).

## Milestone 9: forms declared in code (owner's request, D14/D17)
- **Registry in di.xml (D14):** `Model\Form\CodeFormPool` (`forms` argument: identifier => settings), built on first use by
  `Model\Form\CodeFormBuilder` into an unsaved `Model\Form\CodeForm` (extends `Model\Form`) and validated by the same `Validator`
  (`declaredInCode: true`, so the `code-` prefix is required; stored forms can't use it, M1). The submit endpoint and the delivery
  consumer read the same definition, which a template or layout argument couldn't provide.
- **Settings** = the stored form's field names (`title`, `fields` rows with nested `options`, `delivery_method`, `email_to`, …,
  `store_ids`, default `[0]`). Booleans accept di.xml strings; item names may be keys; translatable di strings (`Phrase`) become strings.
  Unknown keys are errors (typos). Every problem is reported in one message.
- **Errors:** an invalid declaration throws `\InvalidArgumentException` in developer mode; otherwise it is logged once and the form
  doesn't exist (renders nothing, submit answers 404).
- **One path:** `FormResolver` resolves `code-…` identifiers from the pool (active + store view rules); `FormLoader` finds the form of a
  submission with `form_id` NULL and a `code-` identifier (submissions of deleted forms have no such identifier); `FormRepository`
  refuses to save a `CodeForm`. Block, view model, modal display, `?pform=`, prefill, newsletter and delivery are shared.
- **Caching:** no ID, so `AbstractCachedBlock` doesn't block-cache it (nothing stored could clean an entry); the block returns only the
  generic `perfcommerce_form` tag (configuration changes still purge the page).
- **Verified live with a temporary declaration** (`code-live-demo` in the module's `etc/di.xml` and a theme layout file
  `Magento_Cms/layout/cms_page_view_id_pc-forms-demo-empty.xml`; both removed afterwards, with the empty `Magento_Cms` folder created for
  it): rendered on the page with its submit label and URL prefill, submitted ("Declared in code."), `?pform=code-live-demo` opened it in a
  modal on another CMS page, the consumer delivered submission 13 (`form_id` NULL, identifier kept), console empty.
- **Tests:** unit 145 (+ `CodeFormPoolTest`: built once, unknown, developer mode throws, otherwise logged once and null); integration 86
  (+ `Block\CodeFormTest`: di-style string settings rendered through the block and the view model (modal), only the generic tag, not
  block-cached; server validation, storage with `form_id` NULL and delivery; every problem of an invalid declaration; save refused).

## Open items (2026-10-30)
- **Admin browser checks** (form builder dynamic rows and pickers, submissions grid/export/viewer, Page Builder stage) need the admin
  login; integration tests cover the server side.
- **HubSpot live check** needs the test portal ID and form GUID (M5). **reCAPTCHA live check** needs v3 test keys; the server path is
  covered with a stubbed verifier (M3).
