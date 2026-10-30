# PerfCommerce_Forms

Configurable forms for Hyvä storefronts, managed in the admin under **PerfCommerce → Forms**: contact, quote and lead forms with
server-side validation, reCAPTCHA v3, a honeypot and a rate limit, delivered by email (PerfCommerce Base email sender) or to HubSpot,
with a submissions log.

## Requirements
- Magento Open Source / Adobe Commerce 2.4.7 or later, PHP 8.3 or later
- Hyvä Theme 1.5 or later (`hyva-themes/magento2-theme-module`)
- `perfcommerce/module-base` ^1.0 and `perfcommerce/module-modal` ^1.0

## Installation
Production (VCS or private registry):
```bash
composer require perfcommerce/module-forms
bin/magento setup:upgrade
```
Development (path repository `packages/perfcommerce/*`, symlinked): the root `composer.json` requires
`"perfcommerce/module-forms": "^1.0@dev"`.

## Admin
| Item | Location | ACL resource |
|---|---|---|
| Forms grid and form builder | PerfCommerce → Forms | `PerfCommerce_Forms::forms` |
| Submissions grid and viewer | PerfCommerce → Form Submissions | `PerfCommerce_Forms::submissions` |
| Resend submissions | Submissions grid / viewer | `PerfCommerce_Forms::submissions_resend` |
| Delete submissions | Submissions grid / viewer | `PerfCommerce_Forms::submissions_delete` |
| Configuration | Stores → Configuration → PerfCommerce → Forms | `PerfCommerce_Forms::config` |

**Form settings:** enabled, title, identifier (lowercase, unique per store view; `code-` is reserved), store views, submit button label,
CSS classes, newsletter checkbox, reCAPTCHA.

**Fields:** drag-and-drop rows with name (`[a-z0-9_]`, unique; used in emails, URL prefill and as the HubSpot property name), label,
type, required, placeholder, default value, width (full/half), CSS classes, allow prefill, and validation (min/max for numbers,
currency amounts and dates; min/max length and a pattern for text; an email/phone format check for plain text fields). Types: text,
email, phone, number, currency amount, text area, dropdown, radio buttons, checkbox, checkbox group, hidden, date. Dropdowns, radios
and checkbox groups have option rows (label, value, order).

Every form also gets a mandatory **consent checkbox** and, when enabled, a **newsletter checkbox** (texts from the configuration, per
store view, with links), plus a hidden store field that is informational only: the server always uses the request's store view.

**After submit:** a title and message (WYSIWYG) replace the form, or the shopper is redirected (store path or http(s) URL).

**Display as modal:** the form renders inside a PerfCommerce modal (position, width, optional button label).

**Delivery:** email (sender identity, recipients, reply-to = fixed address or the submitter's email field, CC, BCC, email template) or
HubSpot (form GUID). "Store Submissions in Magento" = No deletes a submission once it has been delivered.

Different texts per store view = one form per store view with the same identifier (the store-specific form wins).

## Configuration
| Path | Scope | Default | Meaning |
|---|---|---|---|
| `perfcommerce_forms/general/consent_text` | store view | link to the privacy policy | Consent checkbox label (HTML) |
| `perfcommerce_forms/general/newsletter_text` | store view | "Yes, send me the newsletter…" | Newsletter checkbox label (HTML) |
| `perfcommerce_forms/general/url_param` | store view | Yes | `?pform=<identifier>` opens a form on CMS pages |
| `perfcommerce_forms/delivery/async` | default | Yes | Deliver from the `perfcommerce.forms.process` consumer |
| `perfcommerce_forms/security/rate_limit_count` | default | 5 | Submit attempts per IP address per period (0 = off) |
| `perfcommerce_forms/security/rate_limit_window` | default | 600 | Period in seconds |
| `perfcommerce_forms/hubspot/portal_id` | website | — | HubSpot account ID |
| `perfcommerce_forms/hubspot/newsletter_property` | website | — | Contact property receiving the newsletter checkbox |
| `perfcommerce_forms/hubspot/subscription_type_id` | website | — | Optional subscription type for the newsletter consent |
| `perfcommerce_forms/retention/days` | default | 365 | Days submissions are kept (0 = forever) |
| `recaptcha_frontend/type_for/perfcommerce_forms` | website | No | reCAPTCHA v3 for PerfCommerce Forms (Security → Google reCAPTCHA Storefront) |

**Submissions:** grid with filters (form, store view, date, delivery status and method), the values as text, CSV/XML export,
mass Resend and Delete; a viewer per submission with readable values, context (page, customer, newsletter) and the delivery log.
Resend delivers again right away with the form's current settings (no newsletter sign-up). Submissions older than the retention
period are deleted every night (03:30, cron group `default`) or with
`bin/magento perfcommerce:forms:purge-submissions [--days=N]`.

## Usage
**CMS content (widget):** Insert Widget → "PerfCommerce Form" → choose the form. A form set to "Display as Modal" renders its modal
(and its button, if it has a label).

**Page Builder:** drag **PerfCommerce Form** (Add Content) onto the stage and choose the form. It stores the widget directive, so it
renders and caches exactly like the widget.

**Layout XML:**
```xml
<referenceContainer name="content">
    <block class="PerfCommerce\Forms\Block\Form" name="contact.form">
        <arguments>
            <argument name="identifier" xsi:type="string">contact</argument>
            <!-- or: <argument name="form_id" xsi:type="number">3</argument> -->
        </arguments>
    </block>
</referenceContainer>
```
**Templates (view model):**
```php
$forms = $viewModels->require(\PerfCommerce\Forms\ViewModel\Form::class);
?>
<?= $forms->render('contact') ?>
<button type="button" <?= $forms->getTriggerAttributes('callback') ?>>Call me back</button> <?php /* modal forms */ ?>
```
**Open from a link:** `?pform=<identifier>` on any CMS page (home page included) opens the form in a PerfCommerce modal. The page HTML
is the same with or without the parameter; a tiny script fetches the form from `GET /pcforms/form/modal/identifier/<identifier>/`
(cached by the full page cache, purged with the form). If the page already shows the form, it opens its modal or scrolls to it.
Magento's VCL keeps unknown query parameters in the cache key; add `pform` to the parameters your VCL strips to share the plain page's
cache entry.

**Prefill:** fields with "Allow Prefill" take `?<name>=<value>` from the URL, then the logged-in customer's first name, last name,
email and telephone (matched by field name — `firstname`, `lastname`, `email`, `telephone` — else the first email/phone field) into
fields that are still empty. This happens in the browser (private section `perfcommerce-forms`); the cached HTML never contains
customer data. Hidden fields are never prefilled.

**JavaScript:** `pc-form-submitted` (`detail.form`) is dispatched on `window` after a successful submit; `pc-form-init` when a form's
component starts.

**Forms declared in code** (no database entry): identifiers must start with `code-` (reserved: admin forms can't use it). They are
registered in `di.xml`, because the submit endpoint must find the definition; place them by identifier like any form (layout XML,
view model, `?pform=`). Settings are the form's field names; strings are fine; unknown settings are errors:
```xml
<type name="PerfCommerce\Forms\Model\Form\CodeFormPool">
    <arguments>
        <argument name="forms" xsi:type="array">
            <item name="code-callback" xsi:type="array">
                <item name="title" xsi:type="string" translate="true">Request a callback</item>
                <item name="email_to" xsi:type="string">sales@example.com</item>
                <item name="success_message" xsi:type="string" translate="true">We will call you.</item>
                <item name="fields" xsi:type="array">
                    <item name="phone" xsi:type="array">
                        <item name="name" xsi:type="string">phone</item>
                        <item name="label" xsi:type="string" translate="true">Phone</item>
                        <item name="type" xsi:type="string">tel</item>
                        <item name="required" xsi:type="string">true</item>
                    </item>
                </item>
            </item>
        </argument>
    </arguments>
</type>
```
An invalid declaration throws in developer mode; otherwise it is logged and the form doesn't exist. Code forms aren't block-cached
(they are cached as part of the page); their submissions keep the identifier.

**Styling:** the module registers itself with Hyvä's Tailwind build. After installing, run `bin/magento hyva:config:generate` and
rebuild the theme CSS. Markup follows the Hyvä theme (`field`, `form-input`, `form-select`, `btn btn-primary`); "CSS Classes" only
work for classes in the compiled CSS.

## Submit flow and security
1. The browser validates (UX only), gets a reCAPTCHA v3 token when enabled, and POSTs JSON to `/pcforms/submit` with Hyvä's
   client-side form key, the `hubspotutk` cookie and the page URL/title.
2. The server checks the form key (`403`), the form (`404`), reCAPTCHA (`403`), the honeypot (bots get a fake success; nothing is
   stored) and the rate limit (`429`), then validates every value against the stored definition (`422` with an error per field):
   unknown keys are dropped, values are sanitised (control characters removed, lengths, types, ranges, patterns, option values),
   consent is required. The posted `store_id` is ignored.
3. The submission is stored and handed to the `perfcommerce.forms.process` queue (or delivered right away with "Deliver
   Asynchronously" = No). The shopper gets the success message as soon as it is stored.
4. The consumer signs up for the newsletter (core rules and "Need to Confirm") and delivers by email (PerfCommerce Base sender; Base's
   "Send Asynchronously" applies) or to HubSpot (server-side Forms Submission API with `hutk`, page context and legal consent; never
   from the browser). Network errors, 429 and 5xx are retried after 2 s and 10 s.

Run the consumer with cron (`cron_consumers_runner`; add `perfcommerce.forms.process` if `env.php` restricts consumers) or by hand:
`bin/magento queue:consumers:start perfcommerce.forms.process --max-messages=10` (and `perfcommerce.email.send` for Base's emails).

**Rate limit behind a proxy:** the limit counts per client IP from Magento's `RemoteAddress`, which reads `X-Forwarded-For`. Configure
its `trustedProxies` argument (Varnish, load balancer) so a client can't set its own address in that header.

**Email template:** "PerfCommerce Form Submission" (`perfcommerce_forms_email_template`) lists every field. Variables: `form.title`,
`form.identifier`, `fields` (loop `{{for field in fields}}`; `field.label` and `field.value` are already HTML-escaped, because Magento
outputs loop variables unescaped and ignores modifiers there; `field.text` is the plain value), `submission.id`, `.created_at`,
`.page_url`, `.page_title`, `.newsletter`, `.customer`.

**HubSpot:** field names must be the internal names of HubSpot contact properties. Checkbox groups are sent as `a;b`, checkboxes as
`true`/`false`, dates as `YYYY-MM-DD`.

## Caching
Rendered forms are cached in the **PerfCommerce Forms** cache type (System → Cache Management; also needs "Blocks HTML output").
Pages and cached forms are tagged `perfcommerce_form_<id>`, `perfcommerce_form_<identifier>` and `perfcommerce_form`: saving or
deleting a form cleans exactly its cached HTML and pages; saving the Forms or storefront reCAPTCHA configuration cleans every form
and page that shows one (consent text and captcha markup are in the HTML). Forms with a currency field are cached per currency. The
HTML never contains a form key, token or customer data. A form renders once per page.

## Extension points
**Delivery methods** implement `PerfCommerce\Forms\Model\Delivery\DeliveryInterface` and are added to
`PerfCommerce\Forms\Model\Delivery\DeliveryPool` (`deliveries` argument). **Steps before delivery** implement
`PerfCommerce\Forms\Model\Delivery\Step\StepInterface` and are added to `PerfCommerce\Forms\Model\Delivery\Processor` (`steps`).
**Service contracts:** `FormRepositoryInterface` (`save`, `getById`, `getByIdentifier($identifier, $storeId)`, `getList` with a
`store_id` filter, `delete`, `deleteById`) and `SubmissionRepositoryInterface` (`save`, `getById`, `getList`, `delete`,
`deleteOlderThan`).

## Tests
From the Magento root (in the container):
```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist vendor/perfcommerce/module-forms/Test/Unit
vendor/bin/phpstan analyse -l 6 -c vendor/perfcommerce/module-forms/phpstan.neon.dist vendor/perfcommerce/module-forms
cd dev/tests/integration && ../../../vendor/bin/phpunit -c phpunit.xml.dist ../../../vendor/perfcommerce/module-forms/Test/Integration
```

## License
OSL-3.0. See [LICENSE](LICENSE).
