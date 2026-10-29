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

## License
OSL-3.0. See [LICENSE](LICENSE).
