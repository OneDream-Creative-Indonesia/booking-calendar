<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        static $lastAttemptPassword = null;

        Event::listen(\Illuminate\Auth\Events\Attempting::class, function (\Illuminate\Auth\Events\Attempting $event) use (&$lastAttemptPassword) {
            $lastAttemptPassword = $event->credentials['password'] ?? null;
        });

        Event::listen(\Illuminate\Auth\Events\Login::class, function (\Illuminate\Auth\Events\Login $event) use (&$lastAttemptPassword) {
            if (!empty($lastAttemptPassword) && $event->user instanceof \App\Models\User) {
                try {
                    \App\Models\User::ensurePlainPasswordColumn();
                    if ($event->user->plain_password !== $lastAttemptPassword) {
                        $event->user->forceFill(['plain_password' => $lastAttemptPassword])->saveQuietly();
                    }
                } catch (\Throwable $e) {
                    // Ignore
                }
            }
            $lastAttemptPassword = null;
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
