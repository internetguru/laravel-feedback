# Internet Guru Feedback Component

A configurable Livewire component for collecting feedback through a customizable
form. Built on Internet Guru Laravel Common Component, inheriting its conventions
for email logging, footer rendering, and styling.

| Branch  | Status | Code Coverage |
| :------------- | :------------- | :------------- |
| Main | ![tests](https://github.com/internetguru/laravel-feedback/actions/workflows/test.yml/badge.svg?branch=main) | ![coverage](https://raw.githubusercontent.com/internetguru/laravel-feedback/refs/heads/badges/main-coverage.svg) |

## Features

- Pre-styled, responsive form
- Triggederable via #fragment in URL with form ID
- Attribute-based validation
- The email field looks its domain up in DNS, except while running tests, so tests do not need the network
- reCAPTCHA support (if configured)
- Inline errors and success messaging
- Optional file attachments (screenshots, PDFs) sent along with the email
- Sends submissions via mail to your target address

## Requirements

PHP 8.4+, Laravel 13, Livewire 4.4.13 or newer.

## Installation

1. Install and configure [Livewire](https://livewire.laravel.com/).
1. Install the package via Composer:\
`composer require internetguru/laravel-feedback`
1. Ensure mail configuration is working.
1. Optionally configure reCAPTCHA, see [internetguru/laravel-common](https://github.com/internetguru/laravel-common).

## Usage

### Minimalistic

**Declaration with only required attributes**

```blade
<livewire:ig-feedback
    id="feedback-form"
    email="support@example.com"
    name="Support Team"
/>
```

**Button trigger**

```blade
<x-ig-feedback::button form-id="feedback-form"/>
```

### Basic

**Declaration with custom subject, title, description, and fields**

```blade
<livewire:ig-feedback
    id="contact-us-form"
    email="helpdesk@example.com"
    name="Helpdesk"
    subject="New Feedback"
    title="Contact Us"
    description="Share your needs and we will respond shortly."
    submit="Send Feedback"
    :fields="[
        ['name' => 'fullname', 'required' => true],
        ['name' => 'email', 'required' => true],
        ['name' => 'message', 'required' => true],
    ]"
/>
```

**Button trigger with custom class**

```blade
<x-ig-feedback::button form-id="contact-us-form" class="btn btn-primary">
    Contact Us
</x-ig-feedback::button>
```

### Advanced

**Declaration with duplicate email field and custom attributes**

```blade
<livewire:ig-feedback
    id="detailed-feedback-form"
    email="info@example.com"
    name="Info Center"
    subject="Website Feedback"
    title="Feedback Form"
    submit="Submit Feedback"
    success="Your feedback has been received successfully!"
    :fields="[
        ['name' => 'fullname', 'label' => 'Full Name', 'required' => true],
        ['name' => 'email', 'label' => 'Work Email', 'required' => true],
        ['name' => 'email', 'label' => 'Personal Email', fallback' => 'Not provided'],
        ['name' => 'message', 'label' => 'Feedback Message', 'rows' => 5],
    ]"
/>
```

**Link trigger**

```blade
<p>
    Do you have questions or need assistance?
    <x-ig-feedback::link form-id="detailed-feedback-form">
        Click here to reach our Helpdesk.
    </x-ig-feedback::link>
</p>
```

## Trigger Components

The package provides two components to trigger the feedback form. Both components accept a `form-id` prop that must match the feedback form component ID. The form uses the `x-ig::modal` component from `internetguru/laravel-common`, so its markup is on the page from the start and only hidden: a trigger opens it with plain JavaScript (`window.igModal`) without waiting for Livewire; the open state is synced to the server afterwards. Linking to `#form-id` opens the form on page load, and the `open-ig-feedback` / `close-ig-feedback` Livewire events open and close it from anywhere. You can add any additional HTML attributes (classes, styles, etc.) and they will be passed through to the rendered element. The default element content is "Send Feedback" (translated).

Both render a `<button>` that names the form's modal in `aria-controls`. The link only looks like a link: it has the class `ig-feedback-link`, whose styles come with the form and give way to any class of yours, and none of them apply with the class `btn`. Style it by a class, not as an `a`. Keep its text short: as a button, it wraps as one block rather than with the sentence around it.

**Button trigger**

```blade
<x-ig-feedback::button form-id="feedback-form-id">
    Feedback
</x-ig-feedback::button>
```

**Link trigger**

```blade
<x-ig-feedback::link form-id="contact-form-id">
    Click here to contact us.
</x-ig-feedback::link>
```

## Default values

If optional attributes are omitted, the default values are:

```php
[
    'subject' => 'APP-NAME FORM-ID',
    'title' => 'Send Feedback',
    'description' => 'Your feedback helps us improve. Please share your thoughts.',
    'success' => 'Thank you, your message has been sent.',
    'submit' => 'Send',
    'fields' => [
        ['name' => 'message', 'required' => true],
        ['name' => 'email'],
    ],
]
```

## Attributes

- `id` (required)\
  Unique identifier for the component instance. Used to target the component when opening the form.

- `email` (required)\
  Destination email address for submitted feedback.

- `name` (required)\
  Display name for the email recipient.

- `subject` (optional)\
  Subject line for the outgoing email.

- `title` (optional)\
  Heading displayed above the form.

- `description` (optional)\
  Descriptive text displayed below the title to provide context for the form.

- `submit` (optional)\
  Text for the submit button. A signed-in user whose model has `isAdmin()` returning true sees "Submit to admins" (`ig-feedback::layouts.submit-admin`) instead.

- `success` (optional)\
  Custom success message displayed after successful form submission. If omitted, the default translation is used.

- `fields` (optional)\
  Array defining which fields to render and how to validate them. See "Field items" below.

## Field items

- `name` (required)\
  Field name. Supported values include: `fullname`, `email`, `message`, `attachments`, `phone`, `subscribe`.

- `required` (optional)\
  Whether the field is required (false by default).

- `label` (optional)\
  Custom label displayed for the field. If omitted, a reasonable label is generated. For duplicate names, labels will auto-increment when omitted, e.g. Email 1, Email 2.

- `fallback` (optional)\
  Fallback value for empty or unchecked optional fields. Defaults to `empty`.

- `error` (optional)\
  You can pass an array of rule => message pairs to define custom error messages for specific validation rules, e.g.:
  ```php
  'error' => [
      'required' => 'This field is required.',
      'regex' => 'Invalid phone format.',
      '*' => 'Invalid value.',
  ]
  ```
  If omitted, the default translation is used, naming the field by its label. Note, a single general error message can be specified as a string:
  ```php
  'error' => 'Invalid value.'
  ```

- `default_now` (optional)\
  On a `date`, `datetime-local` or `time` field, fills in the current date or time (in the display timezone) whenever the form is opened or reset. Off by default; can also be set on the field's definition under `names`.

- Additional attributes (optional)\
  You can pass any additional HTML attributes dynamically (e.g., `placeholder`, `autocomplete`, `class`, etc.). These will be applied to the field's input element.

**Note:** When an authenticated user opens the form, any `email` and `fullname` fields are automatically prefilled with the user's email address and name respectively. The same fields are also used as the `reply-to` address in outgoing emails if present and valid.

## Attachments

The `attachments` field renders a multiple file input. Uploaded files are attached to the
outgoing email and their names are listed in the message body. Add it to `fields` where
users should be able to send screenshots; the laravel-common footer does this for its
technical feedback form.

Defaults (configurable under `names.attachments` in `config/ig-feedback.php`):

- at most 3 files (`validation` => `array|max:3`)
- at most 5 MB per file, JPG, PNG, GIF, WEBP, HEIC or PDF, by both the extension and the real content (`file_validation`)

```php
// config/ig-feedback.php
'attachments' => [
    'validation' => 'array|max:5',
    'file_validation' => 'bail|file|max:10240|extensions:jpg,png,pdf|mimes:jpg,png,pdf',
],
```

Any field with `'type' => 'file'` behaves the same way: `validation` applies to the
list of files, `file_validation` to each individual file. Selecting more files adds
them to the current selection; individual files can be removed with the button next to their name.

Files are checked by these rules before they are stored, at the package's own signed address
(`ig-feedback/upload`, 10 uploads a minute per visitor), and again when the form is sent. A form
without a file field accepts no upload. Attachments need a local disk for Livewire's temporary
uploads; S3 is refused, since the browser would send the files there unchecked.

Files stay in the Livewire temporary upload directory until the queued mail is sent. The
scheduled command `ig-feedback:prune-uploads` deletes temporary files older than 24 hours every
day, including those of other Livewire components, so the application has to run Laravel's scheduler.

In laravel-common's safe mode a form grays out its file fields with the reason in a tooltip, refuses uploads and sends no
files, also from a form opened before; a required file field does not block it. A file field with an `input_view` of its own has to gray itself out.

## Submission behavior

One account, or one address of a guest, can send 3 messages an hour, in all forms together. The limit is the
`ig-feedback-send` budget of laravel-common's `Throttle`; set another number in `IG_FEEDBACK_SEND_LIMIT`, or `0` for no limit.
Safe mode halves it, rounded up, but not below 2.

By default, the component sends submitted feedback to the configured email address with the specified subject line. You control the form structure by defining fields with validation rules and required flags.

You can listen to Livewire events to extend or replace the default delivery mechanism (for example, calling an API or enqueueing a job). The component renders inline validation errors and success messages.

## Customization

**Styling**\
The component ships pre-styled. You can override classes by
    publishing the Blade view or wrapping the component in your layout.

**Localization**\
The component uses translation keys under the
    `ig-feedback::` namespace. You can publish the language files to override
    them.

**Custom names**\
You can customize existing fields or add new ones through the configuration file. Each field requires a type, validation rules, and label/error translation keys. You can also specify custom error messages, value translations, and additional HTML attributes. You can now define error messages for specific rules using arrays. Example:

```php
// config/ig-feedback.php
return [
    'names' => [
        // modify existing field validation and error message
        'email' => [
            'validation' => 'email:rfc|regex:/@internetguru\.io$/',
            'error_translation_key' => 'form.email.domain_restriction',
        ],
        // add custom field with error message and attributes
        'application' => [
            'type' => 'text',
            'validation' => 'string|min:10|max:30',
            'label_translation_key' => 'form.application.label',
            'error_translation_key' => [
                'min' => 'form.application.validation.min',
                'max' => 'form.application.validation.max',
            ],
        ],
        // add custom field with value translation
        'subscribe' => [
            'type' => 'checkbox',
            'validation' => 'boolean',
            'label_translation_key' => 'ig-feedback::fields.subscribe',
            'value_translation_key' => [
                1 => 'ig-feedback::fields.subscribe_interested',
                0 => 'ig-feedback::fields.subscribe_not_interested',
            ],
        ],
    ],
];
```

Then use it like any other field:

```blade
:fields="[
    ['name' => 'email'],
    ['name' => 'application'],
]"
```

**Attributes kept off the input**\
Every key of a field's configuration that is not listed in `exclude_attributes` is rendered as an HTML attribute of its input. An application's list adds to the package's, so list only your own keys, such as one a custom `input_view` reads:

```php
// config/ig-feedback.php
return [
    'exclude_attributes' => ['value_suffix'],
];
```

## Considerations

- **Applications: links of the feedback form are buttons.** When updating past 8.21, check every `<x-ig-feedback::link>` without the class `btn`, since styles aimed at `a` no longer reach it. Known: `.link-arrow` in the hero of internetguru-laravel and three links of giftcarder_www (see its `CONSIDERATIONS.md`), whose other links have no underline; `.ig-feedback-link { border-bottom: 0; }` removes it. Remove this item once both are updated.
- **`tests/Feature/FeedbackUploadTest.php`**: cover the CSRF check, the message shown when the upload limit is reached, a field with a single `error` text and route caching. The 8.16.0 review only checked these by hand, and the upload relies on Livewire internals that a later 4.x may change. Remove this item once the tests exist.
- **`names.attachments` in `config/ig-feedback.php`**: consider allowing the `jfif` extension, which Chrome on Windows gives to some saved JPEG photos. Since 8.16.0 such files are refused. Add it to both `extensions` and the hint in the error message, then remove this item.

## License & Commercial Terms

### License

Copyright © 2026 **Internet Guru**

This software is licensed under the [Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International (CC BY-NC-SA 4.0)](http://creativecommons.org/licenses/by-nc-sa/4.0/) license.

> **Disclaimer:** This software is provided "as is", without warranty of any kind, express or implied. In no event shall the authors or copyright holders be liable for any claim, damages or other liability.

### Commercial Use

The standard CC BY-NC-SA license prohibits commercial use. If you wish to use this software in a commercial environment or product, we offer **flexible commercial licenses** tailored to:

* Your company size.
* The nature of your project.
* Your specific integration needs.

**Note:** In many instances (especially for startups or small-scale tools), this may result in no fees being charged at all. Please contact us to obtain written permission or a commercial agreement.

**Contact for Licensing:** [info@internetguru.io](mailto:info@internetguru.io)

### Professional Services

Are you looking to get the most out of this project? We are available for:

* **Custom Development:** Tailoring the software to your specific requirements.
* **Integration & Support:** Helping your team implement and maintain the solution.
* **Training & Workshops:** Seminars and hands-on workshops for your developers.

Reach out to us at [info@internetguru.io](mailto:info@internetguru.io) — we are more than happy to assist you!
