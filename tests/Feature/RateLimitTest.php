<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use App\Models\DoctorProfile;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Login, booking and the contact form each allow a few requests a minute,
 * then send the user back with a message. Limits are set in AppServiceProvider.
 */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function wrongLogin(string $email = 'patient@example.test', string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login.post'), ['email' => $email, 'password' => 'wrong-password']);
    }

    public function test_sixth_wrong_password_in_a_minute_is_blocked(): void
    {
        User::factory()->create(['email' => 'patient@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->wrongLogin()->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);
        }

        $this->wrongLogin()->assertSessionHasErrors(['email' => 'Too many login attempts. Please wait a minute and try again.']);
    }

    public function test_blocked_login_stops_even_the_right_password(): void
    {
        $user = User::factory()->create(['email' => 'patient@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->wrongLogin();
        }

        // The factory's password is "password". It's refused while the limit holds.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post(route('login.post'), ['email' => 'patient@example.test', 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_login_limit_is_per_email_so_other_accounts_still_work(): void
    {
        User::factory()->create(['email' => 'patient@example.test']);
        User::factory()->create(['email' => 'other@example.test']);

        for ($i = 0; $i < 6; $i++) {
            $this->wrongLogin();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post(route('login.post'), ['email' => 'other@example.test', 'password' => 'password']);

        $this->assertAuthenticated();
    }

    public function test_login_works_again_after_a_minute(): void
    {
        $user = User::factory()->create(['email' => 'patient@example.test']);

        for ($i = 0; $i < 6; $i++) {
            $this->wrongLogin();
        }

        $this->travel(61)->seconds();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post(route('login.post'), ['email' => 'patient@example.test', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_sixth_booking_attempt_in_a_minute_is_blocked(): void
    {
        $doctor = User::factory()->doctor()->create();
        DoctorProfile::create([
            'user_id' => $doctor->id,
            'slot_duration_minutes' => 30,
            'working_days' => ['Monday' => '09:00-17:00'],
        ]);
        $monday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');
        $times = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30'];

        foreach ($times as $i => $time) {
            $response = $this->from(route('doctor.profile', $doctor->id))
                ->post(route('appointments.book', $doctor->id), [
                    'patient_name' => 'Guest',
                    'patient_email' => "guest{$i}@example.test",
                    'patient_phone' => '+380671234567',
                    'appointment_date' => $monday,
                    'appointment_time' => $time,
                ]);

            if ($i < 5) {
                $response->assertSessionHas('success');
            } else {
                $response->assertSessionHas('warning', 'Too many booking attempts. Please wait a minute and try again.');
            }
        }

        $this->assertDatabaseCount('appointments', 5);
    }

    public function test_fourth_contact_message_in_a_minute_is_blocked(): void
    {
        Setting::create(['key' => 'contact_email', 'value' => 'clinic@example.test']);

        for ($i = 0; $i < 4; $i++) {
            $response = $this->from('/')->post(route('contact.send'), [
                'name' => 'Visitor',
                'email' => 'visitor@example.test',
                'message' => "Question {$i}",
            ]);

            if ($i < 3) {
                $response->assertSessionHas('success');
            } else {
                $response->assertSessionHas('warning', 'Too many messages. Please wait a minute and try again.');
            }
        }

        Mail::assertSent(ContactFormMail::class, 3);
    }

    private function register(int $i, string $ip = '10.0.0.5', bool $rightCaptcha = true)
    {
        // Loading the form stores the captcha answer in the session.
        $this->withServerVariables(['REMOTE_ADDR' => $ip])->get(route('register'));
        $answer = $rightCaptcha ? session('register_captcha_answer') : 'wrong';

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('register'))
            ->post(route('register.post'), [
                'name' => 'New',
                'surname' => 'Patient',
                'email' => "new{$i}@example.test",
                'phone' => '+38067000000'.$i,
                'password' => 'secret-pass-1',
                'password_confirmation' => 'secret-pass-1',
                'captcha_answer' => $answer,
            ]);
    }

    public function test_fourth_registration_in_an_hour_from_one_ip_is_blocked(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $response = $this->register($i);
            auth()->logout();

            if ($i <= 3) {
                $response->assertSessionHasNoErrors();
            } else {
                $response->assertSessionHasErrors('email');
            }
        }

        $this->assertDatabaseCount('users', 3);
    }

    public function test_failed_registrations_do_not_use_up_the_limit(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->register($i, '10.0.0.5', rightCaptcha: false)->assertSessionHasErrors('captcha_answer');
        }

        $this->register(9)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_limit_is_per_ip_and_resets_after_an_hour(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->register($i);
            auth()->logout();
        }

        $this->register(4, '10.0.0.6')->assertSessionHasNoErrors();
        auth()->logout();

        $this->travel(61)->minutes();
        $this->register(5)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('users', 5);
    }

    public function test_sixth_password_reset_request_in_an_hour_is_blocked(): void
    {
        Notification::fake();
        $users = User::factory()->count(6)->create();

        foreach ($users as $i => $user) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.7'])
                ->from(route('password.request'))
                ->post(route('password.email'), ['email' => $user->email]);

            if ($i < 5) {
                $response->assertSessionHasNoErrors();
            } else {
                $response->assertSessionHasErrors(['email' => 'Too many reset requests. Please try again in an hour.']);
            }
        }

        Notification::assertSentTimes(ResetPassword::class, 5);
    }

    public function test_limits_count_each_visitor_behind_a_proxy_separately(): void
    {
        // On Render every request reaches the app from the same proxy address.
        // Trusting the proxy means the limit follows the visitor's real IP
        // (X-Forwarded-For), so one busy visitor doesn't block everyone else.
        Setting::create(['key' => 'contact_email', 'value' => 'clinic@example.test']);

        $send = fn (string $visitorIp) => $this
            ->withServerVariables(['REMOTE_ADDR' => '10.10.0.1'])
            ->withHeader('X-Forwarded-For', $visitorIp)
            ->from('/')
            ->post(route('contact.send'), [
                'name' => 'Visitor',
                'email' => 'visitor@example.test',
                'message' => 'Hello',
            ]);

        for ($i = 0; $i < 3; $i++) {
            $send('203.0.113.5')->assertSessionHas('success');
        }
        $send('203.0.113.5')->assertSessionHas('warning');

        $send('198.51.100.7')->assertSessionHas('success');
    }
}
