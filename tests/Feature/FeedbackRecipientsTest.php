<?php

namespace Tests\Feature;

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use InternetGuru\LaravelFeedback\Livewire\Feedback;
use InternetGuru\LaravelFeedback\Notification\FeedbackNotification;
use Livewire\Livewire;
use Tests\TestCase;

class FeedbackRecipientsTest extends TestCase
{
    private const PARAMS = [
        'id' => 'contact-form',
        'email' => 'support@example.com',
        'name' => 'Support Team',
        'fields' => [
            ['name' => 'message', 'required' => true],
        ],
    ];

    public function test_blocked_emails_keep_the_form_filled_in()
    {
        Notification::fake();
        config(['ig-common.email_rule_in_tests' => true, 'app.env' => 'production', 'mail.default' => 'log']);

        Livewire::test(Feedback::class, self::PARAMS)
            ->set('formData.0', 'Something is broken.')
            ->call('send')
            ->assertSet('formData.0', 'Something is broken.')
            ->assertNotDispatched('ig-feedback-sent')
            ->assertDispatched('ig-message', type: 'warning', message: __('ig-common::messages.mail.not_sent'));

        Notification::assertNothingSent();
    }

    public function test_recipient_addresses_are_not_exposed_in_plaintext()
    {
        $component = Livewire::test(Feedback::class, self::PARAMS);

        $encrypted = $component->get('encryptedRecipients');
        $this->assertNotEmpty($encrypted);
        $this->assertStringNotContainsString('support@example.com', $encrypted);

        // The component no longer keeps the addresses in any client-visible property.
        $component->assertSet('email', null)->assertSet('name', null);

        $this->assertSame(
            ['support@example.com' => 'Support Team'],
            json_decode(Crypt::decryptString($encrypted), true)
        );
    }

    public function test_the_notification_is_routed_to_the_configured_recipient()
    {
        Notification::fake();

        Livewire::test(Feedback::class, self::PARAMS)
            ->set('formData.0', 'Something is broken.')
            ->call('send')
            ->assertHasNoErrors();

        Notification::assertSentOnDemand(
            FeedbackNotification::class,
            function (FeedbackNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
                return $notifiable->routeNotificationFor('mail') === ['support@example.com' => 'Support Team'];
            }
        );
    }

    public function test_several_recipients_survive_the_round_trip()
    {
        Notification::fake();

        Livewire::test(Feedback::class, [
            'id' => 'contact-form',
            'email' => 'one@example.com, two@example.com',
            'name' => 'Team',
            'fields' => [['name' => 'message', 'required' => true]],
        ])
            ->set('formData.0', 'Hello.')
            ->call('send')
            ->assertHasNoErrors();

        Notification::assertSentOnDemand(
            FeedbackNotification::class,
            function (FeedbackNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
                return $notifiable->routeNotificationFor('mail') === [
                    'one@example.com' => 'Team',
                    'two@example.com' => 'Team',
                ];
            }
        );
    }

    public function test_one_sender_has_a_limit_of_messages_an_hour()
    {
        Notification::fake();
        config(['ig-common.throttle.mode' => 'log', 'ig-common.throttle.budgets.ig-feedback-send.limit' => 2]);
        $send = fn (string $id) => Livewire::test(Feedback::class, ['id' => $id] + self::PARAMS)
            ->set('formData.0', 'Something is broken.')
            ->call('send');

        $send('contact-form')->assertDispatched('ig-feedback-sent');
        $send('another-form')->assertDispatched('ig-feedback-sent');
        $send('contact-form')->assertNotDispatched('ig-feedback-sent')->assertDispatched('ig-message', type: 'error');
        Notification::assertCount(2);

        $this->travel(61)->minutes();
        $send('contact-form')->assertDispatched('ig-feedback-sent');
    }
}
