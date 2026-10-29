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
