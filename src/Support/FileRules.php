<?php

namespace InternetGuru\LaravelFeedback\Support;

/**
 * The configured rules of a file field, shared by the upload and the submission.
 */
class FileRules
{
    public static function isFileField(string $fieldName): bool
    {
        return config("ig-feedback.names.{$fieldName}.type") === 'file';
    }

    public static function list(string $fieldName): string
    {
        return config("ig-feedback.names.{$fieldName}.validation") ?? 'array';
    }

    public static function each(string $fieldName): string
    {
        return config("ig-feedback.names.{$fieldName}.file_validation") ?? 'file|max:5120';
    }
}
