<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        try {
            if (Schema::hasTable('settings')) {
                // This grabs all settings as an array: ['clinic_name' => 'Zenith...', 'contact_email' => '...']
                $settings = Setting::pluck('value', 'key')->all();
                View::share('siteSettings', $settings);
            }
        } catch (\Exception $e) {
            // Just share an empty array if the DB isn't ready yet
            View::share('siteSettings', []);
        }
    }
}
