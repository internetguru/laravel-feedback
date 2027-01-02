# Change Log
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

## [8.23.0] - 2027-01-01

_Stable release based on [8.23.0-rc.1]._

## [8.23.0-rc.1] - 2027-01-01

### Fixed

- The icon of a `<x-ig-feedback::link>` with the class `link-ico` stands as close to its text as in other links.

## [8.22.0] - 2027-01-01

_Stable release based on [8.22.0-rc.1]._

## [8.22.0-rc.1] - 2027-01-01

### Changed

- `<x-ig-feedback::link>` renders a `<button>` that looks like a link, so it also opens the form with the Space key. Styles and scripts of an application aimed at its `a` tag no longer match; use its class `ig-feedback-link`.

### Fixed

- Closing a form that the address opened gives the focus to the link or button that opens it, with laravel-common 15.10 or newer.

## [8.21.0] - 2026-12-31

_Stable release based on [8.21.0-rc.1]._

## [8.21.0-rc.1] - 2026-12-31

### Changed

- While laravel-common blocks emails, a sent form stays filled in and says that the email was not sent.
- English texts spell "email" without a hyphen.
- Require laravel-common `^15.5`.

## [8.20.0] - 2026-12-31

_Stable release based on [8.20.0-rc.1]._

## [8.20.0-rc.1] - 2026-12-31

### Changed

- In safe mode file fields stay in place, grayed out, and tell the reason in a tooltip.
- Require laravel-common `^15.2`.

## [8.19.0] - 2026-12-30

_Stable release based on [8.19.0-rc.1]._

## [8.19.0-rc.1] - 2026-12-30

### Added

- In laravel-common's safe mode forms take no attachments and allow 2 messages an hour. The messages are mailed even when an application limits emails to essential ones.

### Changed

- One account or guest address can send 3 messages an hour instead of 5 (`IG_FEEDBACK_SEND_LIMIT`).
- Require laravel-common `^15.1`.

## [8.18.0] - 2026-12-30

_Stable release based on [8.18.0-rc.1]._

## [8.18.0-rc.1] - 2026-12-30

### Changed

- Works with laravel-common 15.

## [8.17.0] - 2026-12-30

_Stable release based on [8.17.0-rc.1]._

## [8.17.0-rc.1] - 2026-12-30

### Security

- One account, or one address of a guest, can send at most 5 messages an hour (`IG_FEEDBACK_SEND_LIMIT`), so nobody signed in, whom reCAPTCHA does not check, can flood the recipients.

### Changed

- The package requires laravel-common 14.16 or newer.

## [8.16.0] - 2026-12-29

_Stable release based on [8.16.0-rc.1]._

## [8.16.0-rc.1] - 2026-12-29

### Changed

- The package requires Livewire 4.4.13 or newer, which never stores an upload under its original extension.

### Fixed

- An attachment error disappears once another file is uploaded or a file is removed.
- The message about a failed upload names the field by its label.

### Security

- A form without a file field no longer accepts uploads.
- Attachments are checked for size, extension and real content before they are stored, not only when the form is sent. An application with its own `file_validation` should add the `extensions` rule to it.
- One visitor can upload attachments 10 times a minute, and S3 as Livewire's temporary disk is refused.
- Temporary uploads older than 24 hours are deleted every day by the scheduled command `ig-feedback:prune-uploads`.

## [8.15.0] - 2026-12-27

_Stable release based on [8.15.0-rc.1]._

## [8.15.0-rc.1] - 2026-12-27

### Changed

- Internal cleanup only, no change for consumers: the privacy-page section registers unconditionally now that laravel-common 14.12 is required, and the duplicate dev dependencies were removed.

## [8.14.2] - 2026-12-27

### Changed

- The package requires laravel-common 14.12 or newer. The constraint previously also listed the 7–13 majors, but the feedback form and its privacy section cannot run on them.

## [8.14.1] - 2026-12-27

### Security

- Feedback recipient e-mail addresses are no longer sent to the browser in the Livewire component's snapshot; they are held encrypted in the component state and resolved server-side when a message is sent.

### Fixed

- The package no longer fails to boot on laravel-common below 14.12: its privacy-page section registers only where `Support\PrivacyPolicy` is available.

## [8.14.0] - 2026-12-27

_Stable release based on [8.14.0-rc.1]._

## [8.14.0-rc.1] - 2026-12-27

### Added

- A contact-form section for laravel-common's composable privacy page: the data a submission collects and that it is e-mailed and logged. Registered when laravel-common is present.

## [8.13.0] - 2026-12-21

_Stable release based on [8.13.0-rc.1]._

## [8.13.0-rc.1] - 2026-12-21

### Changed

- When Google's reCAPTCHA is blocked, the form says that the security check could not load. Needs laravel-recaptchav3 1.7.

### Fixed

- A form sent again after a validation error is no longer refused by reCAPTCHA: the token is verified only once the fields are valid.

## [8.12.0] - 2026-12-20

_Stable release based on [8.12.0-rc.1]._

## [8.12.0-rc.1] - 2026-12-20

### Changed

- Works with laravel-common 14.

## [8.11.0] - 2026-12-20

_Stable release based on [8.11.0-rc.1]._

## [8.11.0-rc.1] - 2026-12-20

### Changed

- Works with laravel-common 13.

## [8.10.0] - 2026-12-12

_Stable release based on [8.10.0-rc.1]._

## [8.10.0-rc.1] - 2026-12-12

### Changed

- Supports laravel-common 12.

## [8.9.0] - 2026-12-12

_Stable release based on [8.9.0-rc.1]._

## [8.9.0-rc.1] - 2026-12-12

### Changed

- The "Submit to admins" text of the submit button comes from `ig-feedback::layouts.submit-admin`; move an override of `ig-common::layouts.submit-admin` to `lang/vendor/ig-feedback`.

### Fixed

- The form renders for a signed-in user whose model has no `isAdmin()`, such as in an application without laravel-user.
- A field's internal `attribute`, `fallback` and `key` no longer show up as HTML attributes of its input, where a label with a link broke the markup.
- An application's `exclude_attributes` adds to the package's list instead of replacing its entries by position.

## [8.8.0] - 2026-12-01

_Stable release based on [8.8.0-rc.1]._

## [8.8.0-rc.1] - 2026-12-01

### Changed

- Supports laravel-common 11.

## [8.7.0] - 2026-11-26

_Stable release based on [8.7.0-rc.1]._

## [8.7.0-rc.1] - 2026-11-26

### Fixed

- The fields of each form have ids of their own, prefixed with the form's `id` (`contact-form-0` instead of `formData.0`), so a label on a page with several forms focuses its own field; a test selecting `@input-formData.N` selects `@input-{id}-N` now.

## [8.6.0] - 2026-11-20

_Stable release based on [8.6.0-rc.1]._

## [8.6.0-rc.1] - 2026-11-20

### Changed

- Works with laravel-common 10.

### Fixed

- Feedback is sent in applications whose user model has no `isAdmin()` method instead of failing.

## [8.5.0] - 2026-11-14

_Stable release based on [8.5.0-rc.1]._

## [8.5.0-rc.1] - 2026-11-14

### Added

- A `date`, `datetime-local` or `time` field with `default_now` starts filled with the current date or time.

## [8.4.0] - 2026-11-10

_Stable release based on [8.4.0-rc.1]._

## [8.4.0-rc.1] - 2026-11-10

### Changed

- CI installs the GD extension, so the attachment tests run there.

## [8.3.0] - 2026-11-10

_Stable release based on [8.3.0-rc.1]._

## [8.3.0-rc.1] - 2026-11-10

### Changed

- Works with `internetguru/laravel-common` 9.

## [8.2.1] - 2026-10-08

### Fixed

- The e-mail field does not look its domain up in DNS while tests run, so they do not need the network.
- A validation error names the field by its label, such as "E-mail", instead of its key "form data.1".

## [8.2.0] - 2026-09-28

_Stable release based on [8.2.0-rc.1]._

## [8.2.0-rc.1] - 2026-09-28

### Changed

- Supports `internetguru/laravel-common` `^8`.

## [8.1.0] - 2026-09-23

_Stable release based on [8.1.0-rc.1]._

## [8.1.0-rc.1] - 2026-09-23

### Added

- Guidelines for AI agents: `php artisan boost:update` adds how to use this package to the instructions of an application using Laravel Boost.

## [8.0.0] - 2026-09-08

_Stable release based on [8.0.0-rc.1]._

## [8.0.0-rc.1] - 2026-09-08

### Added

- Clean up submitted values before validating them, using each field's input type to decide how — an e-mail field is treated as an e-mail, a message field as free text.

### Changed

- **Breaking.** Require Laravel 13, Livewire 4 and internetguru/laravel-common 7. Support for Laravel 12, Livewire 3 and earlier laravel-common releases is dropped.

### Fixed

- Lock the modal's title, description, success message and submit label. They come from the server, and the e-mail subject is built from them.

## [7.5.4] - 2026-09-02

### Fixed

- Lock the field definitions, so a tampered Livewire payload can no longer replace them and fail in the render pass.

## [7.5.3] - 2026-08-31

### Fixed

- Update composer packages and add support for laravel-common v6.

## [7.5.2] - 2026-08-18

### Fixed

- Fix reCAPTCHA rejecting the first submit of the feedback form.

## [7.5.1] - 2026-08-14

### Fixed

- Fix translations.

## [7.5.0] - 2026-08-12

_Stable release based on [7.5.0-rc.1]._

## [7.5.0-rc.1] - 2026-08-12

### Added

- `close-ig-feedback` Livewire event, closing the form with the given id.

### Changed

- The form is rendered with `x-ig::modal`, so a trigger opens it on the first click instead of waiting for a Livewire round trip.
- Bump `internetguru/laravel-common` to ^5.24.

## [7.4.0] - 2026-08-05

_Stable release based on [7.4.0-rc.1]._

## [7.4.0-rc.1] - 2026-08-05

### Added

- Attachments (screenshots, PDFs) support via the new `attachments` field.
- Support for `file` field types with per-file validation (`file_validation`).
- PHPUnit test suite based on Orchestra Testbench.

### Changed

- Require Laravel 12 or 13, support for Laravel 10 and 11 has been dropped.
- Error message translations are resolved with the parameters of the configured rule, so `:max` and friends can be used in them.

## [7.3.1] - 2026-06-15

### Fixed

- Add support for livewire 4.

## [7.3.0] - 2026-04-07

_Stable release based on [7.3.0-rc.1]._

## [7.3.0-rc.1] - 2026-04-07

### Added

- Send feedback to provider when user is admin.
- Use admin-button-text component on submit button.


## [7.2.0] - 2026-04-03

_Stable release based on [7.2.0-rc.1]._

## [7.2.0-rc.1] - 2026-04-03

### Added

- Automatically include page URL in feedback.
- Support multiple recipient emails.

## [7.1.2] - 2026-03-25

### Fixed

- Allow append suffix to any field.

## [7.1.1] - 2026-02-28

### Fixed

- Fix select fields to default to first option value.

## [7.1.0] - 2026-02-28

_Stable release based on [7.1.0-rc.1]._

## [7.1.0-rc.1] - 2026-02-28

### Changed

- Use `[not provided]` instead of `empty` for not provided field values.

## [7.0.0] - 2026-02-25

_Stable release based on [7.0.0-rc.1]._

## [7.0.0-rc.1] - 2026-02-25

### Changed

- Update laravel common to v5.

## [6.1.10] - 2026-02-25

### Fixed

- Fix readme.

## [6.1.9] - 2026-02-22

### Fixed

- Fix user config priority.

## [6.1.8] - 2026-02-22

### Fixed

- Fix using custom autocomplete.

## [6.1.7] - 2026-01-25

### Fixed

- Add license.

## [6.1.6] - 2025-12-04

### Added

- Accept general error as string.
- Default autocomplete attribute = off.

### Fixed

- Default checklist values might overwrite field delcaration.
- Config error overwrites field declaration.

## [6.1.5] - 2025-12-04

### Fixed

- Read email and name for replyto without fallback.

## [6.1.4] - 2025-12-04

### Changed

- Change default radio and checkbox fallback from 1/0 to Yes/No.

## [6.1.3] - 2025-12-04

### Changed

- Use `empty` instead of `n/a` for empty values.

## [6.1.2] - 2025-12-03

### Fixed

- Fix getting email and fullname to define replyto.

## [6.1.1] - 2025-12-03

### Fixed

- Fix message missing replyto.

## [6.1.0] - 2025-12-03

_Stable release based on [6.1.0-rc.1]._

## [6.1.0-rc.1] - 2025-12-03

### Added

- Prepend a section to email body with form name and description.
- Expose field key in public fields.
- Add subscribe checkbox field type.
- Support custom fallback value for fields, default is `n/a`.
- Support value translation for fields (e.g. boolean to string).

## [6.0.2] - 2025-12-02

### Fixed

- Fix composer requirements.

## [6.0.1] - 2025-12-02

### Fixed

- Strip tags from headers in email and remove colon.

## [6.0.0] - 2025-12-02

_Stable release based on [6.0.0-rc.1]._

## [6.0.0-rc.1] - 2025-12-02

### Changed

- Use new internetguru/laravel-recaptchav3 v1.0.0 package.
- Require PHP 8.4.

## [5.0.6] - 2025-11-14

### Fixed

- Disable recaptcha for now.

## [5.0.5] - 2025-11-14

### Fixed

- Make recaptcha work with livewire.

## [5.0.4] - 2025-11-14

### Fixed

- Fix recaptcha validation.

## [5.0.3] - 2025-11-14

### Fixed

- Add missing csrf for form.

## [5.0.2] - 2025-11-14

### Fixed

- Fix custom validation messages.

## [5.0.1] - 2025-11-14

### Changed

- Refactor error and error_translation_key to be array.

## [5.0.0] - 2025-11-14

_Stable release based on [5.0.0-rc.1]._

## [5.0.0-rc.1] - 2025-11-14

### Added

- Allow to configure custom feedback input view.
- Dispatch `ig-feedback-sent` event with feedback data after feedback is sent.

### Changed

- Implement laravel-common new notification and mail message base classes.
- Merge feedback config recursively.

## [4.2.0] - 2025-11-12

_Stable release based on [4.2.0-rc.1]._

## [4.2.0-rc.1] - 2025-11-10

### Added

- Required attributes validation.
- Support triggering the form via URL fragment (e.g., `#feedback-form-id`).
- Support custom success message.
- Support custom validation error messages for fields.
- Support dynamic attributes for fields.

## [4.1.0] - 2025-11-09

_Stable release based on [4.1.0-rc.1]._

## [4.1.0-rc.1] - 2025-11-07

### Added

- Add button and link trigger components.
- Add an optional description attribute.
- Add phone number validation.

### Changed

- Set a specific default label for optional email.
- Update translations and remove unused.

### Fixed

- Fix value contents in email body.

## [4.0.2] - 2025-11-07

### Fixed

- New feature 'hotfix-petrzpav'.

## [4.0.1] - 2025-11-07

### Fixed

- Fix default translation keys.

## [4.0.0] - 2025-11-07

_Stable release based on [4.0.0-rc.1]._

## [4.0.0-rc.1] - 2025-11-07

### Changed

- Implement new version of feedback, see README.md for details.

## [3.1.3] - 2025-11-06

### Fixed

- Add missing `send from` section.

## [3.1.2] - 2025-11-06

### Fixed

- Show reply-to name iff defined.

## [3.1.1] - 2025-11-06

### Fixed

- Fix header spacing.

## [3.1.0] - 2025-10-14

_Stable release based on [3.1.0-rc.1]._

## [3.1.0-rc.1] - 2025-10-14

### Added

- Configurable `linkHtml` and `linkClass`.

## [3.0.0] - 2025-10-01

_Stable release based on [3.0.0-rc.1]._

## [3.0.0-rc.1] - 2025-10-01

### Changed

- Refactor feedback to configurable livewire component. E.g.
  ```
    <livewire:ig-feedback />
    <livewire:ig-feedback
        title="Feedback"
        subject="New feedback received"
        submit="Send feedback"
        name="optional"
        email="required"
        phone="hidden"
    />
    ```

## [2.1.3] - 2025-09-24

### Fixed

- Update email templates.

## [2.1.2] - 2025-09-24

### Fixed

- Tune up email templates.

## [2.1.1] - 2025-09-24

### Changed

- Update email templates.

## [2.1.0] - 2025-08-25

_Stable release based on [2.1.0-rc.1]._

## [2.1.0-rc.1] - 2025-08-25

### Added

- Add danish translation.

## [2.0.4] - 2025-08-18

### Fixed

- Publish translation files.

## [2.0.3] - 2025-05-20

### Fixed

- Increase textarea height.

## [2.0.2] - 2025-05-15

### Fixed

- Add missing replyto.

## [2.0.1] - 2025-05-15

### Fixed

- Refactor feedback to use Notification instead of Mailable"

## [2.0.0] - 2025-05-15

_Stable release based on [2.0.0-rc.1]._

## [2.0.0-rc.1] - 2025-05-15

### Added

- Use `IgMailable` for sending feedback emails.

### Changed

- Update laravel-common version to `^2`.
- Make email field optional and use it for replyto.

### Removed

- Remove subject field.

## [1.0.0] - 2025-05-09

_Stable release based on [1.0.0-rc.1]._

## [1.0.0-rc.1] - 2025-05-09

### Added

- Use `internetguru/laravel-common` recaptcha.

### Changed

- Change laravel-common version to `^1`.

## [0.4.1] - 2025-04-25

### Fixed

- Change laravel-common version to `^0`.

## [0.4.0] - 2025-04-17

_Stable release based on [0.4.0-rc.1]._

## [0.4.0-rc.1] - 2025-04-17

### Changed

- Update laravel-common version to `^0.13`.

## [0.3.0] - 2025-04-16

_Stable release based on [0.3.0-rc.1]._

## [0.3.0-rc.1] - 2025-04-16

### Changed

- Update laravel-common version to `^0.12`.

## [0.2.0] - 2025-04-16

_Stable release based on [0.2.0-rc.1]._

## [0.2.0-rc.1] - 2025-04-16

### Changed

- Update laravel-common version to `^0.11`.

## [0.1.5] - 2025-04-11

### Fixed

- Update laravel-common version to `^0.10`.

## [0.1.4] - 2025-04-10

### Fixed

- Fix success message translation key.

## [0.1.3] - 2025-04-10

### Fixed

- Fix email success message.
- Fix route registration into web.

## [0.1.2] - 2025-04-10

### Fixed

- Disable form recaptcha.

## [0.1.1] - 2025-04-10

### Removed

- Remove unused feedback js.

## [0.1.0] - 2025-04-10

_Stable release based on [0.1.0-rc.1]._

## [0.1.0-rc.1] - 2025-04-10

## [0.0.0] - 2025-04-10

### Added

- New changelog file.

[Unreleased]: https://github.com/internetguru/laravel-feedback/compare/staging...dev
[8.23.0]: https://github.com/internetguru/laravel-feedback/compare/v8.22.0...v8.23.0
[8.23.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.22.0...staging
[8.22.0]: https://github.com/internetguru/laravel-feedback/compare/v8.21.0...v8.22.0
[8.22.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.21.0...staging
[8.21.0]: https://github.com/internetguru/laravel-feedback/compare/v8.20.0...v8.21.0
[8.21.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.20.0...staging
[8.20.0]: https://github.com/internetguru/laravel-feedback/compare/v8.19.0...v8.20.0
[8.20.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.19.0...staging
[8.19.0]: https://github.com/internetguru/laravel-feedback/compare/v8.18.0...v8.19.0
[8.19.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.18.0...staging
[8.18.0]: https://github.com/internetguru/laravel-feedback/compare/v8.17.0...v8.18.0
[8.18.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.17.0...staging
[8.17.0]: https://github.com/internetguru/laravel-feedback/compare/v8.16.0...v8.17.0
[8.17.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.16.0
[8.16.0]: https://github.com/internetguru/laravel-feedback/compare/v8.15.0...v8.16.0
[8.16.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.15.0...staging
[8.15.0]: https://github.com/internetguru/laravel-feedback/compare/v8.14.2...v8.15.0
[8.15.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.14.2...staging
[8.14.2]: https://github.com/internetguru/laravel-feedback/compare/v8.14.1...v8.14.2
[8.14.1]: https://github.com/internetguru/laravel-feedback/compare/v8.14.0...v8.14.1
[8.14.0]: https://github.com/internetguru/laravel-feedback/compare/v8.13.0...v8.14.0
[8.14.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.13.0...staging
[8.13.0]: https://github.com/internetguru/laravel-feedback/compare/v8.12.0...v8.13.0
[8.13.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.12.0...staging
[8.12.0]: https://github.com/internetguru/laravel-feedback/compare/v8.11.0...v8.12.0
[8.12.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.11.0...staging
[8.11.0]: https://github.com/internetguru/laravel-feedback/compare/v8.10.0...v8.11.0
[8.11.0-rc.1]: https://github.com/internetguru/laravel-feedback/compare/v8.10.0...staging
[8.10.0]: https://github.com/internetguru/laravel-feedback/compare/v8.9.0...v8.10.0
[8.10.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.9.0
[8.9.0]: https://github.com/internetguru/laravel-feedback/compare/v8.8.0...v8.9.0
[8.9.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.8.0
[8.8.0]: https://github.com/internetguru/laravel-feedback/compare/v8.7.0...v8.8.0
[8.8.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.7.0
[8.7.0]: https://github.com/internetguru/laravel-feedback/compare/v8.6.0...v8.7.0
[8.7.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.6.0
[8.6.0]: https://github.com/internetguru/laravel-feedback/compare/v8.5.0...v8.6.0
[8.6.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.5.0
[8.5.0]: https://github.com/internetguru/laravel-feedback/compare/v8.4.0...v8.5.0
[8.5.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.4.0
[8.4.0]: https://github.com/internetguru/laravel-feedback/compare/v8.3.0...v8.4.0
[8.4.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.3.0
[8.3.0]: https://github.com/internetguru/laravel-feedback/compare/v8.2.1...v8.3.0
[8.3.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.2.1
[8.2.1]: https://github.com/internetguru/laravel-feedback/compare/v8.2.0...v8.2.1
[8.2.0]: https://https://github.com/internetguru/laravel-feedback/compare/v8.1.0...v8.2.0
[8.2.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.1.0
[8.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v8.0.0...v8.1.0
[8.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v8.0.0
[8.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v7.5.4...v8.0.0
[8.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v7.5.4
[7.5.4]: https://https://github.com/internetguru/laravel-feedback/compare/v7.5.3...v7.5.4
[7.5.3]: https://https://github.com/internetguru/laravel-feedback/compare/v7.5.2...v7.5.3
[7.5.2]: https://https://github.com/internetguru/laravel-feedback/compare/v7.5.1...v7.5.2
[7.5.1]: https://https://github.com/internetguru/laravel-feedback/compare/v7.5.0...v7.5.1
[7.5.0]: https://https://github.com/internetguru/laravel-feedback/compare/v7.4.0...v7.5.0
[7.5.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v7.4.0
[7.4.0]: https://https://github.com/internetguru/laravel-feedback/compare/v7.3.1...v7.4.0
[7.4.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v7.3.1
[7.3.1]: https://https://github.com/internetguru/laravel-feedback/compare/v7.3.0...v7.3.1
[7.3.0]: https://https://github.com/internetguru/laravel-feedback/compare/v7.2.0...v7.3.0
[7.3.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v7.2.0
[7.2.0]: https://https://github.com/internetguru/laravel-feedback/compare/v7.1.2...v7.2.0
[7.2.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v7.1.2
[7.1.2]: https://https://github.com/internetguru/laravel-feedback/compare/v7.1.1...v7.1.2
[7.1.1]: https://https://github.com/internetguru/laravel-feedback/compare/v7.1.0...v7.1.1
[7.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v7.0.0...v7.1.0
[7.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v7.0.0
[7.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.10...v7.0.0
[7.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v6.1.10
[6.1.10]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.9...v6.1.10
[6.1.9]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.8...v6.1.9
[6.1.8]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.7...v6.1.8
[6.1.7]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.6...v6.1.7
[6.1.6]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.5...v6.1.6
[6.1.5]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.4...v6.1.5
[6.1.4]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.3...v6.1.4
[6.1.3]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.2...v6.1.3
[6.1.2]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.1...v6.1.2
[6.1.1]: https://https://github.com/internetguru/laravel-feedback/compare/v6.1.0...v6.1.1
[6.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v6.0.2...v6.1.0
[6.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v6.0.2
[6.0.2]: https://https://github.com/internetguru/laravel-feedback/compare/v6.0.1...v6.0.2
[6.0.1]: https://https://github.com/internetguru/laravel-feedback/compare/v6.0.0...v6.0.1
[6.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.6...v6.0.0
[6.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v5.0.6
[5.0.6]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.5...v5.0.6
[5.0.5]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.4...v5.0.5
[5.0.4]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.3...v5.0.4
[5.0.3]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.2...v5.0.3
[5.0.2]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.1...v5.0.2
[5.0.1]: https://https://github.com/internetguru/laravel-feedback/compare/v5.0.0...v5.0.1
[5.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v4.2.0...v5.0.0
[5.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v4.2.0
[4.2.0]: https://https://github.com/internetguru/laravel-feedback/compare/v4.1.0...v4.2.0
[4.2.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v4.1.0
[4.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v4.0.2...v4.1.0
[4.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v4.0.2
[4.0.2]: https://https://github.com/internetguru/laravel-feedback/compare/v4.0.1...v4.0.2
[4.0.1]: https://https://github.com/internetguru/laravel-feedback/compare/v4.0.0...v4.0.1
[4.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v3.1.3...v4.0.0
[4.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v3.1.3
[3.1.3]: https://https://github.com/internetguru/laravel-feedback/compare/v3.1.2...v3.1.3
[3.1.2]: https://https://github.com/internetguru/laravel-feedback/compare/v3.1.1...v3.1.2
[3.1.1]: https://https://github.com/internetguru/laravel-feedback/compare/v3.1.0...v3.1.1
[3.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v3.0.0...v3.1.0
[3.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v3.0.0
[3.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v2.1.3...v3.0.0
[3.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v2.1.3
[2.1.3]: https://https://github.com/internetguru/laravel-feedback/compare/v2.1.2...v2.1.3
[2.1.2]: https://https://github.com/internetguru/laravel-feedback/compare/v2.1.1...v2.1.2
[2.1.1]: https://https://github.com/internetguru/laravel-feedback/compare/v2.1.0...v2.1.1
[2.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v2.0.4...v2.1.0
[2.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v2.0.4
[2.0.4]: https://https://github.com/internetguru/laravel-feedback/compare/v2.0.3...v2.0.4
[2.0.3]: https://https://github.com/internetguru/laravel-feedback/compare/v2.0.2...v2.0.3
[2.0.2]: https://https://github.com/internetguru/laravel-feedback/compare/v2.0.1...v2.0.2
[2.0.1]: https://https://github.com/internetguru/laravel-feedback/compare/v2.0.0...v2.0.1
[2.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v1.0.0...v2.0.0
[2.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v1.0.0
[1.0.0]: https://https://github.com/internetguru/laravel-feedback/compare/v0.4.1...v1.0.0
[1.0.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v0.4.1
[0.4.1]: https://https://github.com/internetguru/laravel-feedback/compare/v0.4.0...v0.4.1
[0.4.0]: https://https://github.com/internetguru/laravel-feedback/compare/v0.3.0...v0.4.0
[0.4.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v0.3.0
[0.3.0]: https://https://github.com/internetguru/laravel-feedback/compare/v0.2.0...v0.3.0
[0.3.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v0.2.0
[0.2.0]: https://https://github.com/internetguru/laravel-feedback/compare/v0.1.5...v0.2.0
[0.2.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v0.1.5
[0.1.5]: https://https://github.com/internetguru/laravel-feedback/compare/v0.1.4...v0.1.5
[0.1.4]: https://https://github.com/internetguru/laravel-feedback/compare/v0.1.3...v0.1.4
[0.1.3]: https://https://github.com/internetguru/laravel-feedback/compare/v0.1.2...v0.1.3
[0.1.2]: https://https://github.com/internetguru/laravel-feedback/compare/v0.1.1...v0.1.2
[0.1.1]: https://https://github.com/internetguru/laravel-feedback/compare/v0.1.0...v0.1.1
[0.1.0]: https://https://github.com/internetguru/laravel-feedback/compare/v0.0.0...v0.1.0
[0.1.0-rc.1]: https://github.com/internetguru/laravel-feedback/releases/tag/v0.0.0
[0.0.0]: git log v0.0.0
