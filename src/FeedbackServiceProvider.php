<?php

namespace InternetGuru\LaravelFeedback;

use Illuminate\Support\ServiceProvider;
use InternetGuru\LaravelCommon\Support\PrivacyPolicy;
use InternetGuru\LaravelFeedback\Livewire\Feedback;
use Livewire\Livewire;

class FeedbackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ig-feedback.php', 'ig-feedback');

        // Apply recursive merge for published config
        $publishedConfig = config('ig-feedback', []);
        $defaultConfig = require __DIR__.'/../config/ig-feedback.php';

        $config = array_replace_recursive($defaultConfig, $publishedConfig);
        // A list merged by position would let the application's entries overwrite the package's
        $config['exclude_attributes'] = array_values(array_unique([
            ...$defaultConfig['exclude_attributes'],
            ...$publishedConfig['exclude_attributes'] ?? [],
        ]));

        config(['ig-feedback' => $config]);
    }

    public function boot(): void
    {
        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'ig-feedback');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ig-feedback');

        // Register Livewire component
        Livewire::component('ig-feedback', Feedback::class);

        // The contact-form section of the shared privacy page, where laravel-common provides it
        if (class_exists(PrivacyPolicy::class)) {
            PrivacyPolicy::register('feedback', 'ig-feedback::privacy.feedback', 40);
        }

        // Publish assets
        $this->publishes([
            __DIR__.'/../config/ig-feedback.php' => config_path('ig-feedback.php'),
        ], 'ig-feedback:config');
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/ig-feedback'),
        ], 'ig-feedback:views');
        $this->publishes([
            __DIR__.'/../lang' => base_path('lang/vendor/ig-feedback'),
        ], 'ig-feedback:lang');
    }
}
