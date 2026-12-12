<?php

namespace Tests\Feature;

use InternetGuru\LaravelFeedback\FeedbackServiceProvider;
use InternetGuru\LaravelFeedback\Livewire\Feedback;
use Livewire\Livewire;
use Tests\TestCase;

class FeedbackExcludeAttributesTest extends TestCase
{
    public function test_internal_field_data_stays_out_of_the_input_attributes()
    {
        Livewire::test(Feedback::class, ['id' => 'support-form', 'email' => 'support@example.com', 'name' => 'Support'])
            ->assertDontSeeHtml(' attribute="')
            ->assertDontSeeHtml(' fallback="')
            ->assertDontSeeHtml(' key="formData');
    }

    public function test_an_application_list_adds_to_the_package_list()
    {
        config(['ig-feedback.exclude_attributes' => ['value_suffix']]);

        (new FeedbackServiceProvider($this->app))->register();

        $excluded = config('ig-feedback.exclude_attributes');
        $this->assertContains('value_suffix', $excluded);
        $this->assertContains('name', $excluded);
        $this->assertContains('default_now', $excluded);
        $this->assertContains('fallback', $excluded);
    }
}
