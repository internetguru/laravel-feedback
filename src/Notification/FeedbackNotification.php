<?php

namespace InternetGuru\LaravelFeedback\Notification;

use Illuminate\Mail\Attachment;
use Illuminate\Notifications\Messages\MailMessage;
use InternetGuru\LaravelCommon\Contracts\EssentialNotification;
use InternetGuru\LaravelCommon\Notifications\BaseNotification;

// Mailed in safe mode too, as the form tells the visitor that the message was sent
class FeedbackNotification extends BaseNotification implements EssentialNotification
{
    /**
     * @param  array<int, array<string, mixed>>  $feedback
     * @param  array<int, array{disk: string, path: string, name: string, mime: string}>  $attachments
     */
    public function __construct(
        public array $feedback,
        public string $subject,
        public array $attachments = [],
    ) {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = parent::toMail($notifiable)
            ->subject($this->subject)
            ->view(
                [
                    'html' => 'ig-feedback::emails.feedback-html',
                    'text' => 'ig-feedback::emails.feedback-plain',
                ],
                [
                    'feedback' => $this->feedback,
                ],
            );

        foreach ($this->attachments as $attachment) {
            $message->attach(
                Attachment::fromStorageDisk($attachment['disk'], $attachment['path'])
                    ->as($attachment['name'])
                    ->withMime($attachment['mime'])
            );
        }

        $email = collect($this->feedback)->firstWhere('name', 'email')['original_value'] ?? null;
        $fullname = collect($this->feedback)->firstWhere('name', 'fullname')['original_value'] ?? null;

        if (! empty($email)) {
            $message = $message->replyTo($email, $fullname);
        }

        return $message;
    }
}
