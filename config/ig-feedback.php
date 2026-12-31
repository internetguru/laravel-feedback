<?php

return [
    // Messages one account, or one address of a guest, may send in an hour, in all forms together, half of it in safe mode; 0 for no limit
    'send_limit' => (int) env('IG_FEEDBACK_SEND_LIMIT', 3),

    /*
    |--------------------------------------------------------------------------
    | Field Name Definitions
    |--------------------------------------------------------------------------
    |
    | Define custom field types with their validation rules, labels, and views.
    | Each field name can have: type, validation, label_translation_key, view
    |
    */
    'names' => [
        'fullname' => [
            'type' => 'text',
            'validation' => 'string|min:2|max:100',
            'label_translation_key' => 'ig-feedback::fields.fullname',
            'autocomplete' => 'name',
        ],
        'email' => [
            'type' => 'email',
            'validation' => 'email:rfc,dns|max:255',
            'label_translation_key' => 'ig-feedback::fields.email',
            'autocomplete' => 'email',
        ],
        'message' => [
            'type' => 'textarea',
            'validation' => 'string|min:2|max:2000',
            'label_translation_key' => 'ig-feedback::fields.message',
            'rows' => 8,
        ],
        'phone' => [
            'type' => 'tel',
            'validation' => 'string|regex:/^(?:[0-9\s\-\(\)\.+]*\d){7,15}$/|max:50',
            'error_translation_key' => [
                '*' => 'ig-feedback::fields.phone.validation',
            ],
            'label_translation_key' => 'ig-feedback::fields.phone',
            'autocomplete' => 'tel',
        ],
        'attachments' => [
            'type' => 'file',
            'multiple' => true,
            'accept' => 'image/jpeg,image/png,image/gif,image/webp,image/heic,application/pdf',
            'validation' => 'array|max:3',
            'file_validation' => 'bail|file|max:5120|extensions:jpg,jpeg,png,gif,webp,heic,pdf|mimes:jpg,jpeg,png,gif,webp,heic,pdf',
            'label_translation_key' => 'ig-feedback::fields.attachments',
            'error_translation_key' => [
                'max' => 'ig-feedback::fields.attachments.max_files',
                '*.extensions' => 'ig-feedback::fields.attachments.mimes',
                '*.mimes' => 'ig-feedback::fields.attachments.mimes',
                '*.max' => 'ig-feedback::fields.attachments.max_size',
                '*.uploaded' => 'ig-feedback::fields.attachments.max_size',
            ],
            'input_view' => 'ig-feedback::attachments',
        ],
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
    'exclude_attributes' => [
        'name',
        'label',
        'error',
        'validation',
        'label_translation_key',
        'error_translation_key',
        'value_translation_key',
        'input_view',
        'values',
        'file_validation',
        'default_now',
        'attribute',
        'fallback',
        'key',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sanitization
    |--------------------------------------------------------------------------
    |
    | Maps a field's input type to a pipeline from internetguru/laravel-common.
    | The form is dynamic - its properties are formData.0 … formData.N - so
    | neither the property name nor the generic validation rules say what a
    | field holds. The input type does, and it is always present.
    |
    | Ignored when laravel-common's sanitization is not in use.
    |
    */

    'sanitize_pipelines' => [
        'text' => 'name',
        'email' => 'email',
        'tel' => 'phone',
        'url' => 'url',
        'number' => 'number',
        'textarea' => 'text',
        'select' => 'name',
        'checkbox' => 'flag',
        'datetime-local' => 'datetime',
    ],
];
