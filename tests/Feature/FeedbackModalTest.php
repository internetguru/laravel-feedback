<?php

namespace Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use InternetGuru\LaravelFeedback\Livewire\Feedback;
use InternetGuru\LaravelRecaptchaV3\RecaptchaV3;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class FeedbackModalTest extends TestCase
{
    private const PARAMS = [
        'id' => 'support-form',
        'email' => 'support@example.com',
        'name' => 'Support Team',
    ];

    public function test_closed_modal_is_rendered_hidden_so_it_can_be_opened_without_a_round_trip()
    {
        Livewire::test(Feedback::class, self::PARAMS)
            ->assertSet('isOpen', false)
            ->assertSeeHtml('id="support-form-modal" class="ig-modal d-none"')
            ->assertSeeHtml('window.igModal.close(\'support-form-modal\')')
            ->assertSee(__('ig-feedback::layouts.modal.title'));
    }

    public function test_open_modal_drops_the_hidden_class()
    {
        Livewire::test(Feedback::class, self::PARAMS)
            ->set('isOpen', true)
            ->assertSeeHtml('id="support-form-modal" class="ig-modal"')
            ->assertDontSeeHtml('class="ig-modal d-none"');
    }

    public function test_the_open_and_close_events_keep_the_server_state_in_sync()
    {
        Livewire::test(Feedback::class, self::PARAMS)
            ->dispatch('open-ig-feedback', id: 'support-form')
            ->assertSet('isOpen', true)
            ->dispatch('close-ig-feedback', id: 'support-form')
            ->assertSet('isOpen', false);
    }

    public function test_events_for_another_form_are_ignored()
    {
        Livewire::test(Feedback::class, self::PARAMS)
            ->set('isOpen', true)
            ->dispatch('close-ig-feedback', id: 'other-form')
            ->assertSet('isOpen', true);
    }

    public function test_triggers_open_the_modal_with_plain_javascript()
    {
        $link = $this->blade('<x-ig-feedback::link form-id="support-form" />');
        $link->assertSee("window.igModal.open('support-form-modal')", false);
        $link->assertDontSee('Livewire.dispatch', false);

        $button = $this->blade('<x-ig-feedback::button form-id="support-form" />');
        $button->assertSee("window.igModal.open('support-form-modal')", false);
        $button->assertDontSee('Livewire.dispatch', false);
    }

    public function test_triggers_are_buttons_that_name_the_modal_they_open()
    {
        foreach (['link', 'button'] as $trigger) {
            $html = $this->blade("<x-ig-feedback::{$trigger} form-id=\"support-form\" class=\"chev\" />");
            $html->assertSee('<button', false);
            $html->assertSee('type="button"', false);
            $html->assertSee('aria-controls="support-form-modal"', false);
            $html->assertDontSee('href', false);
        }

        $this->blade('<x-ig-feedback::link form-id="support-form" class="chev" />')
            ->assertSee('class="ig-feedback-link chev"', false);
        Livewire::test(Feedback::class, self::PARAMS)->assertSeeHtml('data-testid="ig-feedback-link-style"');
    }

    public function test_recaptcha_is_rendered_while_the_modal_is_still_closed()
    {
        // The modal is opened client-side, so the token snippet has to be in the markup
        // from the start; otherwise the first submit is rejected for a missing token.
        $this->enableRecaptcha();

        Livewire::test(Feedback::class, self::PARAMS)
            ->assertSet('isOpen', false)
            ->assertSeeHtml("grecaptcha.execute('sitekey', {action: 'feedback_send'})");
    }

    public function test_the_recaptcha_token_is_not_spent_on_invalid_fields()
    {
        $recaptcha = $this->mock(RecaptchaV3::class);
        $recaptcha->shouldReceive('isEnabled')->andReturn(false);
        $recaptcha->shouldReceive('livewire')->andReturn('');
        $recaptcha->shouldNotReceive('verify');

        Livewire::test(Feedback::class, self::PARAMS)->call('send')->assertHasErrors('formData.0');
    }

    public function test_a_refused_token_sends_nothing()
    {
        Notification::fake();
        $recaptcha = $this->mock(RecaptchaV3::class);
        $recaptcha->shouldReceive('isEnabled')->andReturn(false);
        $recaptcha->shouldReceive('livewire')->andReturn('');
        $recaptcha->shouldReceive('verify')->once()->with('token', null, 'feedback_send')->andReturn(false);

        Livewire::test(Feedback::class, self::PARAMS)
            ->set('formData.0', 'Hello there')
            ->set('recaptchaToken', 'token')
            ->call('send')
            ->assertDispatched('ig-message', type: 'error', message: __('recaptchav3::messages.failed'));

        Notification::assertNothingSent();
    }

    public function test_the_field_definitions_cannot_be_replaced_by_the_client()
    {
        // The definitions are built in mount() and drive both the rendered inputs and
        // the validation rules, so even a well-formed replacement is refused.
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(Feedback::class, self::PARAMS)->set('fields', [['name' => 'email']]);
    }

    private function enableRecaptcha(): void
    {
        $this->app->instance(RecaptchaV3::class, new class('https://www.google.com/recaptcha', 'sitekey', 'secret', null, 0.7, app(HttpFactory::class), app(Request::class)) extends RecaptchaV3
        {
            public function isEnabled(): bool
            {
                return true;
            }
        });
    }

    public function test_the_fields_of_each_form_keep_ids_of_their_own()
    {
        foreach (['contact-form', 'inquiry-form'] as $id) {
            Livewire::test(Feedback::class, ['id' => $id, 'email' => 'support@example.com', 'name' => 'Support', 'fields' => [['name' => 'email']]])
                ->assertSeeHtml('id="'.$id.'-0"')
                ->assertDontSeeHtml('id="formData.0"');
        }
    }

    public function test_the_submit_button_reads_submit_to_admins_only_for_an_admin()
    {
        $params = self::PARAMS + ['submit' => 'Ask us'];
        $label = fn () => Livewire::test(Feedback::class, $params)->viewData('submitLabel');

        $this->assertSame('Ask us', $label());

        $this->actingAs(new GenericUser(['id' => 1]));
        $this->assertSame('Ask us', $label());

        $this->actingAs($this->userWithAdminFlag(false));
        $this->assertSame('Ask us', $label());

        $this->actingAs($this->userWithAdminFlag(true));
        $this->assertSame(__('ig-feedback::layouts.submit-admin'), $label());
        Livewire::test(Feedback::class, $params)->assertSee(__('ig-feedback::layouts.submit-admin'));
    }

    private function userWithAdminFlag(bool $isAdmin): GenericUser
    {
        return new class(['id' => 2, 'admin' => $isAdmin]) extends GenericUser
        {
            public function isAdmin(): bool
            {
                return $this->attributes['admin'];
            }
        };
    }
}
