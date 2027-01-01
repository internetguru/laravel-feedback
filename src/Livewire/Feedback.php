<?php

namespace InternetGuru\LaravelFeedback\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InternetGuru\LaravelCommon\Support\EmailRule;
use InternetGuru\LaravelCommon\Support\SafeMode;
use InternetGuru\LaravelCommon\Support\Throttle;
use InternetGuru\LaravelCommon\Traits\SanitizesInput;
use InternetGuru\LaravelFeedback\Notification\FeedbackNotification;
use InternetGuru\LaravelFeedback\Support\FileRules;
use InternetGuru\LaravelRecaptchaV3\Traits\WithRecaptcha;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use LogicException;

class Feedback extends Component
{
    use SanitizesInput;
    use WithFileUploads {
        _finishUpload as private finishLivewireUpload;
    }
    use WithRecaptcha;

    #[Locked]
    public string $id;

    /**
     * The recipient addresses (email => name), encrypted so they never reach the
     * browser in the component's snapshot. Resolved in mount(), read in send().
     */
    #[Locked]
    public string $encryptedRecipients = '';

    #[Locked]
    public string $pageUrl = '';

    /**
     * Presentation text, resolved in mount() from the component's arguments and
     * the package translations. The client never sets these - $subject in
     * particular becomes the notification's e-mail subject - so they are locked
     * against the update payload like the rest of the component's configuration.
     */
    #[Locked]
    public ?string $subject = null;

    #[Locked]
    public ?string $title = null;

    #[Locked]
    public ?string $description = null;

    #[Locked]
    public ?string $success = null;

    #[Locked]
    public ?string $submit = null;

    /**
     * Field definitions, built in mount() from the component's arguments and the
     * `ig-feedback.names` config. The view iterates them and send() derives the
     * validation rules from them, so nothing the client sends belongs here.
     *
     * @var array<int, array<string, mixed>>
     */
    #[Locked]
    public array $fields = [];

    /** @var array<int|string, mixed> */
    public array $formData = [];

    public bool $isOpen = false;

    /**
     * @param  string|array<int|string, string>  $email
     * @param  array<int, array<string, mixed>>|null  $fields
     * @return void
     */
    public function mount(
        string $id,
        string|array $email,
        string $name,
        ?string $subject = null,
        ?string $title = null,
        ?string $description = null,
        ?string $success = null,
        ?string $submit = null,
        ?array $fields = null
    ) {
        $recipients = $this->parseRecipients($email, $name);

        try {
            Validator::make(
                data: ['id' => $id, 'recipients' => $recipients],
                rules: [
                    'id' => 'required|string|regex:/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/',
                    'recipients' => 'required|array|min:1',
                    'recipients.*' => 'required|string|min:2|max:100',
                ]
            )->validate();
            Validator::make(
                data: ['emails' => array_keys($recipients)],
                rules: ['emails.*' => 'required|email:rfc|max:255'],
            )->validate();
        } catch (ValidationException $e) {
            $errors = collect($e->errors())->flatten()->implode(', ');
            throw new InvalidArgumentException('Feedback component error: '.$errors);
        }
        $this->encryptedRecipients = Crypt::encryptString(json_encode($recipients, JSON_THROW_ON_ERROR));
        $this->id = $id;
        $this->pageUrl = url()->full();
        $this->subject = $subject ?? config('app.name').' '.$id;
        $this->title = $title ?? __('ig-feedback::layouts.modal.title');
        $this->submit = $submit ?? __('ig-feedback::fields.submit');
        $this->description = $description ?? __('ig-feedback::layouts.modal.description');
        $this->success = $success ?? __('ig-feedback::layouts.modal.success');

        $defaultFields = [
            ['name' => 'message', 'required' => true],
            ['name' => 'email', 'label' => __('ig-feedback::fields.email_optional')],
        ];

        $this->fields = $this->normalizeFields($fields ?? $defaultFields);
        $this->initializeFormData();
    }

    /**
     * Parse email recipients from string or array input.
     *
     * @param  string|array<int|string, string>  $email
     * @return array<string, string>
     */
    protected function parseRecipients(string|array $email, string $name): array
    {
        if (is_array($email)) {
            $recipients = [];
            foreach ($email as $key => $value) {
                if (is_string($key) && filter_var($key, FILTER_VALIDATE_EMAIL)) {
                    $recipients[$key] = $value;
                } else {
                    $recipients[$value] = $name;
                }
            }

            return $recipients;
        }

        $emails = array_map('trim', explode(',', $email));

        $recipients = [];
        foreach ($emails as $e) {
            $recipients[$e] = $name;
        }

        return $recipients;
    }

    /**
     * The decrypted recipient map, kept encrypted in the snapshot so the
     * addresses never reach the browser.
     *
     * @return array<string, string>
     */
    protected function recipients(): array
    {
        if ($this->encryptedRecipients === '') {
            return [];
        }

        /** @var array<string, string> $recipients */
        $recipients = json_decode(Crypt::decryptString($this->encryptedRecipients), true, 512, JSON_THROW_ON_ERROR);

        return $recipients;
    }

    /**
     * Normalize fields by generating labels for duplicate names
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeFields(array $fields): array
    {
        $nameCounts = [];
        $normalized = [];

        foreach ($fields as $field) {
            $fieldName = $field['name'] ?? '';
            $isRequired = (bool) ($field['required'] ?? false);
            $config = config("ig-feedback.names.{$fieldName}", []);
            $field['autocomplete'] = $field['autocomplete'] ?? $config['autocomplete'] ?? 'off';

            if (! isset($nameCounts[$fieldName])) {
                $nameCounts[$fieldName] = 0;
            }
            $nameCounts[$fieldName]++;

            // convert to array if error messages are not array
            if (isset($field['error']) && ! is_array($field['error'])) {
                $field['error'] = ['*' => $field['error']];
            }
            if (isset($config['error_translation_key']) && ! is_array($config['error_translation_key'])) {
                $config['error_translation_key'] = ['*' => $config['error_translation_key']];
            }
            // update field error messages from config
            foreach ($config['error_translation_key'] ?? [] as $rule => $key) {
                if (! isset($field['error'][$rule])) {
                    $field['error'][$rule] = __($key, $this->ruleParameters($rule, $config));
                }
            }

            // Handle value translations
            if (isset($config['value_translation_key']) && is_array($config['value_translation_key'])) {
                $field['values'] = [];
                foreach ($config['value_translation_key'] as $val => $key) {
                    $field['values'][$val] = __($key);
                }
            }

            // Make sure checkbox / radio default values are translated
            if (in_array($config['type'] ?? '', ['checkbox', 'radio'])) {
                if (! isset($field['values'][0])) {
                    $field['values'][0] = __('ig-feedback::fields.no');
                }
                if (! isset($field['values'][1])) {
                    $field['values'][1] = __('ig-feedback::fields.yes');
                }
            }

            // Generate label if not provided
            if (! isset($field['label'])) {
                $labelKey = $config['label_translation_key'] ?? "ig-feedback::fields.{$fieldName}";
                $baseLabel = __($labelKey);

                // Add counter for duplicates
                if ($nameCounts[$fieldName] > 1) {
                    $field['label'] = "{$baseLabel} {$nameCounts[$fieldName]}";
                } else {
                    // Check if there will be duplicates
                    $totalCount = count(array_filter($fields, fn ($f) => ($f['name'] ?? '') === $fieldName));
                    if ($totalCount > 1) {
                        $field['label'] = "{$baseLabel} 1";
                    } else {
                        $field['label'] = $baseLabel;
                    }
                }
            }

            // Validation messages name the field by its label, without the optional mark
            $field['attribute'] = $field['label'];

            if (! $isRequired) {
                $field['label'] .= ' ('.__('ig-feedback::fields.optional').')';
            }

            // Set default fallback if not provided
            if (! isset($field['fallback'])) {
                $field['fallback'] = __('ig-feedback::fields.not_provided');
            }

            $normalized[] = $field;
        }

        return $normalized;
    }

    /**
     * Collect the parameters of the configured validation rules, so error message
     * translations can use them as placeholders, e.g. :max for the `max:5120` rule.
     *
     * Rules prefixed with `*.` are validated per file and read their parameters
     * from `file_validation` instead of `validation`.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, string>
     */
    protected function ruleParameters(string $rule, array $config): array
    {
        $validation = str_starts_with($rule, '*.')
            ? ($config['file_validation'] ?? '')
            : ($config['validation'] ?? '');

        $parameters = [];
        foreach (explode('|', $validation) as $definition) {
            if (! str_contains($definition, ':')) {
                continue;
            }
            [$name, $parameter] = explode(':', $definition, 2);
            $parameters[$name] = $parameter;
        }

        return $parameters;
    }

    /**
     * Initialize form data array based on fields
     */
    protected function initializeFormData(): void
    {
        foreach ($this->fields as $index => $field) {
            $fieldName = $field['name'] ?? '';
            $config = config("ig-feedback.names.{$fieldName}", []);
            $options = $field['options'] ?? $config['options'] ?? [];
            $useOptionKeys = $field['useoptionkeys'] ?? $config['useoptionkeys'] ?? false;

            $this->formData[$index] = $this->isFileField($fieldName)
                ? []
                : $this->getFirstOptionValue($options, $useOptionKeys);
            $fieldKey = "formData.{$index}";
            $this->fields[$index]['key'] = $fieldKey;
        }

        // Pre-fill name and email if logged user
        if (auth()->check() && empty(array_filter($this->formData))) {
            $emailFilled = false;
            $fullnameFilled = false;

            foreach ($this->fields as $index => $field) {
                $fieldName = $field['name'] ?? '';

                // Fill first email field
                if ($fieldName === 'email' && ! $emailFilled) {
                    $this->formData[$index] = auth()->user()->email ?? '';
                    $emailFilled = true;
                }

                // Fill first fullname field
                if ($fieldName === 'fullname' && ! $fullnameFilled) {
                    $this->formData[$index] = auth()->user()->name ?? '';
                    $fullnameFilled = true;
                }
            }
        }

        // After the sign-in prefill, which only runs on an otherwise empty form
        foreach ($this->fields as $index => $field) {
            $this->formData[$index] = $this->currentDateValue($field) ?? $this->formData[$index];
        }
    }

    /**
     * The current date or time in the field's input format, for a date, time or
     * datetime-local field that opts in with `default_now`.
     *
     * @param  array<string, mixed>  $field
     */
    protected function currentDateValue(array $field): ?string
    {
        $config = config("ig-feedback.names.{$field['name']}", []);
        if (! ($field['default_now'] ?? $config['default_now'] ?? false)) {
            return null;
        }

        $format = match ($field['type'] ?? $config['type'] ?? '') {
            'date' => 'Y-m-d',
            'datetime-local' => 'Y-m-d\\TH:i',
            'time' => 'H:i',
            default => null,
        };

        return $format === null ? null : now()->toDisplayTimezone()->format($format);
    }

    /**
     * Whether the given field name is configured as a file upload field
     */
    /**
     * The sanitization pipeline for each form field, keyed by its property path.
     *
     * The form is built at runtime, so its properties are formData.0 …
     * formData.N: the name carries no meaning and the rules are generic, which
     * leaves the field's input type as the only thing that says what the value
     * is. File fields are left out - their values are arrays of uploads, not
     * strings.
     *
     * Read by the SanitizesInput trait on the way into validation, so send()
     * gets its values from validate() rather than cleaning anything itself.
     *
     * @return array<string, string>
     */
    protected function sanitizeTypes(): array
    {
        $pipelines = config('ig-feedback.sanitize_pipelines', []);
        $map = [];

        foreach ($this->fields as $field) {
            $type = config("ig-feedback.names.{$field['name']}.type", 'text');

            if (isset($pipelines[$type], $field['key'])) {
                $map[$field['key']] = $pipelines[$type];
            }
        }

        return $map;
    }

    protected function isFileField(string $fieldName): bool
    {
        return FileRules::isFileField($fieldName);
    }

    /**
     * Replaces Livewire's own step, which lets any form upload any file.
     *
     * @param  string  $name
     * @param  array<int, array<string, mixed>>  $fileInfo
     * @param  bool  $isMultiple
     * @return void
     */
    #[Renderless]
    public function _startUpload($name, $fileInfo, $isMultiple)
    {
        $field = $this->uploadField($name);
        $this->refuseUploadInSafeMode($name);

        if (FileUploadConfiguration::isUsingS3()) {
            throw new LogicException('Feedback attachments cannot be checked on S3; set livewire.temporary_file_upload.disk to a local disk.');
        }

        $url = (new GenerateSignedUploadUrl)->signedRoute(
            'ig-feedback.upload',
            now()->addMinutes(FileUploadConfiguration::maxUploadTime()),
            ['field' => $field['name'], 'attribute' => $this->fieldAttribute($field), 'messages' => $field['error'] ?? []],
        );

        $this->dispatch('upload:generatedSignedUrl', name: $name, url: $url)->self();
    }

    /**
     * @param  string  $name
     * @param  array<int, string>  $tmpPath
     * @param  bool  $isMultiple
     * @param  bool  $append
     * @return void
     */
    public function _finishUpload($name, $tmpPath, $isMultiple, $append = true)
    {
        $this->uploadField($name);
        $this->refuseUploadInSafeMode($name);
        $this->clearFieldErrors($name);

        $this->finishLivewireUpload($name, $tmpPath, $isMultiple, $append);
    }

    /**
     * Livewire replaces the word "files" in the messages too, not only in their keys,
     * and names the field by its key when the upload fails without a message.
     *
     * @param  string  $name
     * @param  string|null  $errorsInJson
     * @param  bool  $isMultiple
     * @return void
     */
    public function _uploadErrored($name, $errorsInJson, $isMultiple)
    {
        $field = $this->uploadField($name);
        $this->dispatch('upload:errored', name: $name)->self();

        $errors = json_decode($errorsInJson ?? '', true)['errors'] ?? [];
        if (! is_array($errors) || $errors === []) {
            throw ValidationException::withMessages([
                $name => __('validation.uploaded', ['attribute' => $this->fieldAttribute($field)]),
            ]);
        }

        throw ValidationException::withMessages(
            collect($errors)->mapWithKeys(fn ($messages, $key) => [preg_replace('/^files/', $name, (string) $key) => $messages])->all()
        );
    }

    /**
     * The file field an upload is meant for; any other target is refused.
     *
     * @return array<string, mixed>
     */
    private function uploadField(string $name): array
    {
        $field = collect($this->fields)->firstWhere('key', $name);

        abort_unless($field !== null && $this->isFileField($field['name'] ?? ''), 403);

        return $field;
    }

    private function refuseUploadInSafeMode(string $name): void
    {
        if (SafeMode::active()) {
            throw ValidationException::withMessages([$name => __('ig-feedback::fields.attachments.paused')]);
        }
    }

    /** @param array<string, mixed> $field */
    private function fieldAttribute(array $field): string
    {
        return $field['attribute'] ?? $field['label'] ?? $field['name'] ?? '';
    }

    /**
     * Clear the errors of the field and of its individual files.
     */
    private function clearFieldErrors(string $key): void
    {
        $this->setErrorBag(array_filter(
            $this->getErrorBag()->messages(),
            fn (string $errorKey): bool => $errorKey !== $key && ! str_starts_with($errorKey, "{$key}."),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    /**
     * Remove a single uploaded file from a file field
     */
    public function removeAttachment(int $index, int $fileIndex): void
    {
        if (! isset($this->formData[$index]) || ! is_array($this->formData[$index])) {
            return;
        }

        unset($this->formData[$index][$fileIndex]);
        $this->formData[$index] = array_values($this->formData[$index]);
        $this->clearFieldErrors("formData.{$index}");
    }

    /**
     * Describe an uploaded file so it can be attached to the queued notification.
     *
     * The file stays in the Livewire temporary upload directory, which Livewire prunes itself.
     *
     * @return array{disk: string, path: string, name: string, mime: string}
     */
    protected function describeAttachment(TemporaryUploadedFile $file): array
    {
        return [
            'disk' => FileUploadConfiguration::disk(),
            'path' => FileUploadConfiguration::path($file->getFilename(), false),
            'name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
        ];
    }

    /**
     * Get the value of the first option
     *
     * @param  array<int|string, mixed>  $options
     */
    protected function getFirstOptionValue(array $options, bool $useOptionKeys = false): string
    {
        if (empty($options)) {
            return '';
        }

        $firstKey = array_key_first($options);
        $firstOption = $options[$firstKey];

        if (is_array($firstOption)) {
            return (string) ($firstOption['id'] ?? '');
        }

        if ($useOptionKeys) {
            return (string) $firstKey;
        }

        return (string) $firstOption;
    }

    /**
     * @param  string|null  $id
     * @return void
     */
    #[On('open-ig-feedback')]
    public function openFeedback($id = null)
    {
        if ($id === $this->id) {
            $this->isOpen = true;
        }
    }

    /**
     * Client-side close, the modal is already hidden in the browser.
     *
     * @param  string|null  $id
     * @return void
     */
    #[On('close-ig-feedback')]
    public function closeFeedback($id = null)
    {
        if ($id === $this->id) {
            $this->isOpen = false;
        }
    }

    /** @return void */
    public function closeModal()
    {
        $this->isOpen = false;
        $this->dispatch('ig-feedback-closed', id: $this->id);
    }

    /** @return void */
    public function send()
    {
        // Build validation rules and messages dynamically based on fields
        $rules = [];
        $messages = [];
        $attributes = [];
        foreach ($this->fields as $index => $field) {
            $fieldName = $field['name'] ?? '';
            // Without rules its value is not validated, so files uploaded before are not sent and a required one does not block the form
            if (SafeMode::active() && $this->isFileField($fieldName)) {
                continue;
            }
            $isRequired = $field['required'] ?? false;
            $config = config("ig-feedback.names.{$fieldName}", []);
            $validation = $config['validation'] ?? 'string|max:255';
            if (app()->runningUnitTests()) {
                $validation = $this->withoutDnsCheck($validation);
            }
            $attributes[$field['key']] = $this->fieldAttribute($field);
            $rules[$field['key']] = $isRequired ? "required|{$validation}" : "nullable|{$validation}";
            if (($config['type'] ?? '') === 'file') {
                $rules["{$field['key']}.*"] = FileRules::each($fieldName);
            }
            foreach ($field['error'] ?? [] as $rule => $message) {
                $messages["{$field['key']}.{$rule}"] = $message;
            }
        }

        $data = $this->validate($rules, $messages, $attributes);

        // The form stays filled in, as nothing would be sent
        if (EmailRule::isBroken()) {
            $this->dispatch('ig-message', ...EmailRule::result(''));

            return;
        }

        // Google accepts each token once, so a form refused by its fields must not spend it
        try {
            $this->verifyRecaptcha('feedback_send');
        } catch (ValidationException $e) {
            $this->dispatch('ig-message',
                type: 'error',
                message: $e->getMessage(),
            );

            return;
        }

        if (config('ig-feedback.send_limit') > 0 && Throttle::exceeded('ig-feedback-send')) {
            $this->dispatch('ig-message',
                type: 'error',
                message: __('ig-common::errors.ratelimit'),
            );

            return;
        }

        // Prepare data for email
        $emailData = [
            [
                'label' => $this->title.' ('.$this->id.')',
                'value' => $this->description,
                'name' => 'description',
            ],
            [
                'label' => __('ig-feedback::fields.url'),
                'value' => $this->pageUrl,
                'name' => 'url',
            ],
        ];
        $attachments = [];
        foreach ($this->fields as $index => $field) {
            // The validated values, not the properties: prepareForValidation()
            // cleans them on the way in and deliberately leaves the form
            // holding what the person typed.
            $value = $data['formData'][$index] ?? null;

            if ($this->isFileField($field['name'] ?? '')) {
                $files = array_filter(
                    is_array($value) ? $value : [],
                    fn ($file) => $file instanceof TemporaryUploadedFile
                );
                $names = [];
                foreach ($files as $file) {
                    $attachment = $this->describeAttachment($file);
                    $attachments[] = $attachment;
                    $names[] = $attachment['name'];
                }
                $value = implode(', ', $names);
            }

            $originalValue = $value;

            if (isset($field['values'])) {
                $normalizedKey = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

                if (isset($field['values'][$normalizedKey])) {
                    $value = $field['values'][$normalizedKey];
                }
            }

            if (! empty($value) && isset($field['value_suffix'])) {
                $value .= $field['value_suffix'];
            }

            if (empty($value) && $value !== '0' && $value !== 0) {
                $value = $field['fallback'];
            }

            $emailData[] = [
                'label' => $field['label'] ?? '',
                'value' => $value,
                'original_value' => $originalValue,
                'name' => $field['name'] ?? '',
                'key' => $field['key'] ?? '',
            ];
        }

        $recipients = $this->recipients();
        $user = auth()->user();
        if ($user !== null && method_exists($user, 'isAdmin') && $user->isAdmin()) {
            $recipients = [__('ig-common::layouts.provider.email') => __('ig-common::layouts.provider.name')];
        }

        Notification::route('mail', $recipients)->notify(
            (new FeedbackNotification($emailData, (string) $this->subject, $attachments))->locale(app()->getLocale())
        );

        // Reset form
        $this->initializeFormData();
        $this->dispatch('ig-message', ...EmailRule::result((string) $this->success));

        $this->dispatch('ig-feedback-sent', id: $this->id, fields: $emailData);

        // Close modal after successful send
        $this->closeModal();
    }

    protected function submitLabel(): string
    {
        $user = auth()->user();

        return $user && method_exists($user, 'isAdmin') && $user->isAdmin()
            ? __('ig-feedback::layouts.submit-admin')
            : (string) $this->submit;
    }

    /** @return View */
    public function render()
    {
        return view('ig-feedback::livewire.feedback', ['submitLabel' => $this->submitLabel()]);
    }

    /**
     * The rules with the e-mail domain lookup left out, so tests do not depend on the network.
     */
    private function withoutDnsCheck(string $rules): string
    {
        return implode('|', array_map(function (string $rule): string {
            if (! str_starts_with($rule, 'email:')) {
                return $rule;
            }
            $options = array_diff(explode(',', substr($rule, strlen('email:'))), ['dns']);

            return $options === [] ? 'email' : 'email:'.implode(',', $options);
        }, explode('|', $rules)));
    }
}
