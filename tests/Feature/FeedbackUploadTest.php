<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use InternetGuru\LaravelFeedback\Livewire\Feedback;
use InternetGuru\LaravelFeedback\Notification\FeedbackNotification;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeedbackUploadTest extends TestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    private const HEIC = "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic";

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(FileUploadConfiguration::disk());
    }

    /** @param array<int, array<string, mixed>> $fields */
    private function form(array $fields = [['name' => 'message', 'required' => true], ['name' => 'attachments']]): Testable
    {
        return Livewire::test(Feedback::class, [
            'id' => 'support-form',
            'email' => 'support@example.com',
            'name' => 'Support Team',
            'fields' => $fields,
        ])->set('isOpen', true);
    }

    /** A real file, since a fake one takes its type from its name instead of its content. */
    private function file(string $name, string $content): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'ig-feedback');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function uploadUrl(Testable $form): string
    {
        $form->call('_startUpload', 'formData.1', [], true);

        return collect($form->effects['dispatches'])->firstWhere('name', 'upload:generatedSignedUrl')['params']['url'];
    }

    private function upload(string $url, UploadedFile ...$files): TestResponse
    {
        return $this->post($url, ['files' => $files], ['Accept' => 'application/json']);
    }

    /** @return array<int, string> */
    private function storedFiles(): array
    {
        return FileUploadConfiguration::storage()->allFiles(FileUploadConfiguration::path());
    }

    public function test_a_real_upload_reaches_the_notification(): void
    {
        Notification::fake();
        $form = $this->form();

        $paths = $this->upload(
            $this->uploadUrl($form),
            $this->file('report.pdf', self::PDF),
            $this->file('IMG_0001.HEIC', self::HEIC),
        )->assertOk()->json('paths');

        $this->assertCount(2, $paths);
        foreach ($paths as $path) {
            $this->assertStringEndsWith('.bin', $path);
        }

        $form->call('_finishUpload', 'formData.1', $paths, true)
            ->set('formData.0', 'Something is broken.')
            ->call('send')
            ->assertHasNoErrors();

        Notification::assertSentOnDemand(
            FeedbackNotification::class,
            fn (FeedbackNotification $notification) => array_column($notification->attachments, 'name') === ['report.pdf', 'IMG_0001.HEIC']
        );
    }

    public function test_safe_mode_takes_no_files_and_sends_none_uploaded_before(): void
    {
        Notification::fake();
        $form = $this->form([['name' => 'message', 'required' => true], ['name' => 'attachments', 'required' => true]])
            ->assertDontSee(__('ig-feedback::fields.attachments.paused'));
        $url = $this->uploadUrl($form);
        $paths = $this->upload($url, $this->file('report.pdf', self::PDF))->assertOk()->json('paths');
        $form->call('_finishUpload', 'formData.1', $paths, true);
        config(['ig-common.safe.enabled' => true]);

        $this->upload($url, $this->file('report.pdf', self::PDF))->assertForbidden();
        $form->call('_startUpload', 'formData.1', [], true)->assertHasErrors('formData.1');
        $form->call('_finishUpload', 'formData.1', $paths, true)->assertHasErrors('formData.1');

        $form->set('formData.0', 'Something is broken.')
            ->assertSeeHtml('data-bs-title="'.__('ig-feedback::fields.attachments.paused').'"')
            ->assertDontSee('report.pdf')
            ->call('send')
            ->assertHasNoErrors();
        Notification::assertSentOnDemand(FeedbackNotification::class, fn (FeedbackNotification $notification) => $notification->attachments === []);
    }

    /** @return array<string, array{string, string}> */
    public static function refusedFiles(): array
    {
        return [
            'a script' => ['shell.php', "<?php system('id');"],
            'a script named as a photo' => ['photo.jpg', "<?php system('id');"],
            'a PDF named as a page' => ['invoice.html', self::PDF],
            'a PDF named as a script' => ['invoice.pHp', self::PDF],
        ];
    }

    #[DataProvider('refusedFiles')]
    public function test_a_wrong_file_is_refused_before_it_is_stored(string $name, string $content): void
    {
        $form = $this->form();

        $response = $this->upload($this->uploadUrl($form), $this->file($name, $content))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['files.0' => __('ig-feedback::fields.attachments.mimes')]);

        $this->assertSame([], $this->storedFiles());

        $form->call('_uploadErrored', 'formData.1', $response->getContent(), true)
            ->assertHasErrors('formData.1.0')
            ->assertSee(__('ig-feedback::fields.attachments.mimes'));
    }

    public function test_one_wrong_file_stops_the_whole_upload(): void
    {
        $this->upload(
            $this->uploadUrl($this->form()),
            $this->file('report.pdf', self::PDF),
            $this->file('shell.php', '<?php'),
        )->assertUnprocessable();

        $this->assertSame([], $this->storedFiles());
    }

    public function test_large_and_too_many_files_are_refused_before_they_are_stored(): void
    {
        $url = $this->uploadUrl($this->form());

        $this->upload($url, $this->file('huge.pdf', self::PDF.str_repeat(' ', 6000 * 1024)))
            ->assertJsonValidationErrors(['files.0' => __('ig-feedback::fields.attachments.max_size', ['max' => 5120])]);
        $this->upload($url, ...array_map(
            fn (int $i) => $this->file("{$i}.pdf", self::PDF),
            range(1, 4)
        ))->assertJsonValidationErrors(['files' => __('ig-feedback::fields.attachments.max_files', ['max' => 3])]);

        $this->assertSame([], $this->storedFiles());
    }

    public function test_a_field_keeps_its_own_error_message(): void
    {
        $url = $this->uploadUrl($this->form([
            ['name' => 'message'],
            ['name' => 'attachments', 'error' => ['*.extensions' => 'Photos only, please.']],
        ]));

        $this->upload($url, $this->file('shell.php', '<?php'))
            ->assertJsonValidationErrors(['files.0' => 'Photos only, please.']);
    }

    public function test_a_valid_upload_clears_only_the_errors_of_its_field(): void
    {
        $form = $this->form();
        $url = $this->uploadUrl($form);
        $refused = $this->upload($url, $this->file('shell.php', '<?php'))->getContent();
        $paths = $this->upload($url, $this->file('report.pdf', self::PDF))->json('paths');

        $form->call('_uploadErrored', 'formData.1', $refused, true)
            ->assertHasErrors('formData.1.0')
            ->call('_finishUpload', 'formData.1', $paths, true)
            ->assertHasNoErrors();

        $form->call('send')
            ->assertHasErrors('formData.0')
            ->call('_finishUpload', 'formData.1', $paths, true)
            ->assertHasErrors('formData.0');
    }

    public function test_removing_a_file_clears_the_upload_error(): void
    {
        $form = $this->form();
        $url = $this->uploadUrl($form);
        $paths = $this->upload($url, $this->file('report.pdf', self::PDF))->json('paths');
        $refused = $this->upload($url, $this->file('shell.php', '<?php'))->getContent();

        $form->call('_finishUpload', 'formData.1', $paths, true)
            ->call('_uploadErrored', 'formData.1', $refused, true)
            ->assertHasErrors('formData.1.0')
            ->call('removeAttachment', 1, 0)
            ->assertHasNoErrors();
    }

    public function test_messages_name_the_field_by_its_label(): void
    {
        config(['ig-feedback.names.scan' => ['type' => 'file', 'validation' => 'array', 'file_validation' => 'file|max:1']]);
        $form = $this->form([['name' => 'message'], ['name' => 'scan', 'label' => 'Your scan']]);

        $this->upload($this->uploadUrl($form), $this->file('scan.pdf', self::PDF.str_repeat(' ', 2048)))
            ->assertJsonValidationErrors(['files.0' => 'The Your scan field must not be greater than 1 kilobytes.']);
        $form->call('_uploadErrored', 'formData.1', null, true)
            ->assertHasErrors('formData.1')
            ->assertSee('The Your scan failed to upload.');
    }

    public function test_a_form_without_a_file_field_accepts_no_upload(): void
    {
        $fields = [['name' => 'message'], ['name' => 'email']];

        $this->form($fields)->call('_startUpload', 'formData.1', [], true)->assertForbidden();
        $this->form($fields)->call('_finishUpload', 'formData.1', [], true)->assertForbidden();
    }

    public function test_a_file_cannot_be_uploaded_into_another_property(): void
    {
        $this->form()->call('_startUpload', 'formData.0', [], true)->assertForbidden();
        $this->form()->call('_startUpload', 'formData', [], true)->assertForbidden();
        $this->form()->call('_finishUpload', 'formData.0', [], true)->assertForbidden();
        $this->form()->call('_uploadErrored', 'formData.0', null, true)->assertForbidden();
    }

    public function test_the_upload_address_has_to_be_signed(): void
    {
        $file = $this->file('report.pdf', self::PDF);
        $url = $this->uploadUrl($this->form());

        $this->upload(route('ig-feedback.upload', ['field' => 'attachments']), $file)->assertForbidden();
        $this->upload(str_replace('field=attachments', 'field=message', $url), $file)->assertForbidden();
        $this->travel(6)->minutes();
        $this->upload($url, $file)->assertForbidden();

        $this->assertSame([], $this->storedFiles());
    }

    public function test_uploads_are_limited_per_visitor(): void
    {
        $url = $this->uploadUrl($this->form());

        foreach (range(1, 10) as $i) {
            $this->upload($url, $this->file('report.pdf', self::PDF))->assertOk();
        }

        $this->upload($url, $this->file('report.pdf', self::PDF))->assertTooManyRequests();
    }

    public function test_s3_is_refused(): void
    {
        config(['livewire.temporary_file_upload.disk' => 's3', 'filesystems.disks.s3.driver' => 's3']);

        $this->expectException(LogicException::class);

        $this->form()->call('_startUpload', 'formData.1', [], true);
    }

    public function test_old_temporary_files_are_deleted_every_day(): void
    {
        $storage = FileUploadConfiguration::storage();
        $storage->put(FileUploadConfiguration::path('old.php'), 'old');
        $storage->put(FileUploadConfiguration::path('new.bin'), 'new');
        touch($storage->path(FileUploadConfiguration::path('old.php')), now()->subHours(25)->getTimestamp());

        $this->artisan('ig-feedback:prune-uploads')->assertSuccessful();

        $this->assertSame([FileUploadConfiguration::path('new.bin')], $this->storedFiles());
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'ig-feedback:prune-uploads'));
        $this->assertSame('0 0 * * *', $event?->expression);
    }

    public function test_the_visitor_cannot_choose_the_rules_of_another_field(): void
    {
        config(['ig-feedback.names.anything' => ['type' => 'file', 'validation' => 'array', 'file_validation' => 'file']]);

        $this->post($this->uploadUrl($this->form()), [
            'field' => 'anything',
            'files' => [$this->file('shell.php', "<?php system('id');")],
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertSame([], $this->storedFiles());
    }

    public function test_requests_without_a_valid_signature_do_not_use_up_the_limit(): void
    {
        $url = $this->uploadUrl($this->form());

        foreach (range(1, 11) as $i) {
            $this->upload(route('ig-feedback.upload'), $this->file('report.pdf', self::PDF))->assertForbidden();
        }

        $this->upload($url, $this->file('report.pdf', self::PDF))->assertOk();
    }

    /** @return array<string, array{string, bool}> */
    public static function storedContents(): array
    {
        return [
            'a script' => ["<?php system('id');", false],
            'a PDF' => [self::PDF, true],
        ];
    }

    #[DataProvider('storedContents')]
    public function test_the_real_content_is_checked_again_when_the_form_is_sent(string $content, bool $sent): void
    {
        Notification::fake();
        $form = $this->form();

        // In tests Livewire takes the type of a stored file from its metadata, not from its content
        $this->app->detectEnvironment(fn () => 'production');
        config(['livewire.temporary_file_upload.disk' => 'local', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.com']);
        Storage::fake('local');
        $storage = FileUploadConfiguration::storage();
        $storage->put(FileUploadConfiguration::path('stored.bin'), $content);
        $storage->put(FileUploadConfiguration::path('stored.bin.json'), (string) json_encode([
            'name' => 'report.pdf', 'type' => 'application/pdf', 'size' => strlen($content), 'hash' => 'report.pdf',
        ]));

        $form->call('_finishUpload', 'formData.1', [TemporaryUploadedFile::signPath('stored.bin')], true)
            ->set('formData.0', 'Something is broken.')
            ->call('send');

        if ($sent) {
            $form->assertHasNoErrors();
            Notification::assertSentOnDemand(FeedbackNotification::class);
        } else {
            $form->assertHasErrors(['formData.1.0' => 'mimes']);
            Notification::assertNothingSent();
        }
    }
}
