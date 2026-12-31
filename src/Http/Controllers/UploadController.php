<?php

namespace InternetGuru\LaravelFeedback\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use InternetGuru\LaravelCommon\Support\SafeMode;
use InternetGuru\LaravelFeedback\Support\FileRules;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Livewire's own upload endpoint stores any file up to 12 MB and leaves the
 * form's rules for later, so the feedback form uploads here instead.
 */
class UploadController
{
    public function __invoke(Request $request): JsonResponse
    {
        // An address signed before safe mode is still valid
        abort_if(SafeMode::active(), 403);

        // From the signed address only, since a value in the request body is the visitor's own
        $fieldName = (string) $request->query('field');
        abort_unless(FileRules::isFileField($fieldName), 403);

        $messages = [];
        foreach ((array) $request->query('messages', []) as $rule => $message) {
            $messages["files.{$rule}"] = $message;
        }

        $attribute = (string) $request->query('attribute', $fieldName);

        $validated = $request->validate([
            'files' => 'required|'.FileRules::list($fieldName),
            'files.*' => FileRules::each($fieldName),
        ], $messages, ['files' => $attribute, 'files.*' => $attribute]);

        /** @var array<int, UploadedFile> $files */
        $files = $validated['files'];

        return response()->json([
            'paths' => array_map(fn (UploadedFile $file): string => $this->store($file), array_values($files)),
        ]);
    }

    private function store(UploadedFile $file): string
    {
        $path = FileUploadConfiguration::storeTemporaryFile($file, FileUploadConfiguration::disk());

        return TemporaryUploadedFile::signPath(basename($path));
    }
}
