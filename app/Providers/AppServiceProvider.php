<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureRateLimiting();

        try {
            if (Schema::hasTable('settings')) {
                $settings = Setting::pluck('value', 'key')->all();
                View::share('siteSettings', $settings);
            }
        } catch (\Exception $e) {
            View::share('siteSettings', []);
        }
    }

    /**
     * Named rate limiters, used with the `throttle:<name>` middleware in routes/web.php.
     * Each one sends the user back to the form with a readable message instead of a bare 429 page.
     */
    private function configureRateLimiting(): void
    {
        // Login: 5 tries a minute for each email address from each IP, which slows down password guessing.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()
                    ->withErrors(['email' => 'Too many login attempts. Please wait a minute and try again.'])
                    ->onlyInput('email');
            });
        });

        // Booking: guests can book too, so limit by user when logged in and by IP otherwise.
        RateLimiter::for('booking', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => back()
                    ->withInput()
                    ->with('warning', 'Too many booking attempts. Please wait a minute and try again.'));
        });

        // Contact form: every message emails the clinic, so keep it low to stop spam.
        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(3)
                ->by($request->ip())
                ->response(fn () => back()
                    ->withInput()
                    ->with('warning', 'Too many messages. Please wait a minute and try again.'));
        });
    }
}
