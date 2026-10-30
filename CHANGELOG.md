# Changelog
All notable changes to this module are documented here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
versioning: [SemVer](https://semver.org/).

## [Unreleased]
### Added
- Module skeleton (`PerfCommerce_Forms`, `perfcommerce/module-forms`), depending on `perfcommerce/module-base` and
  `perfcommerce/module-modal`.
- `perfcommerce_form`, `perfcommerce_form_store` and `perfcommerce_form_submission` tables; `FormRepositoryInterface`; identifier
  unique per store view; fields stored as JSON with typed value objects and validation.
- Admin grid and form builder under PerfCommerce → Forms (`PerfCommerce_Forms::forms`): fields (12 types) as drag-and-drop rows with
  validation settings and nested option rows, success message or redirect, display as a PerfCommerce modal, email or HubSpot delivery.
- Configuration (PerfCommerce → Forms): consent and newsletter checkbox texts (WYSIWYG, per store view), pform URL opening, async
  delivery, rate limit, HubSpot portal, retention; "Enable for PerfCommerce Forms" in the storefront reCAPTCHA settings.
- `perfcommerce_forms` cache type; default email template "PerfCommerce Form Submission".
- Storefront form (block, CMS widget "PerfCommerce Form", view model) with Hyvä markup, client-side validation and a JSON submit;
  display as a PerfCommerce modal.
- `POST /pcforms/submit`: form key, reCAPTCHA v3, honeypot, rate limit, server-side validation against the stored definition.
- Delivery by email (PerfCommerce Base sender) or to HubSpot (server-side Forms Submission API), from the `perfcommerce.forms.process`
  queue or inline; newsletter sign-up (core rules, double opt-in).
- Prefill from the URL and the logged-in customer (private section `perfcommerce-forms`); `?pform=<identifier>` on CMS pages opens a
  form in a modal from a cacheable fragment.
- Submissions grid (filters, CSV export, payload viewer, resend, delete) and a nightly retention job
  (`bin/magento perfcommerce:forms:purge-submissions`).
- Page Builder content type "PerfCommerce Form" (Add Content section; stores the widget directive).
- Forms declared in code (`code-` identifiers, registered in `di.xml` via `CodeFormPool`) through the same rendering, submit and
  delivery.
