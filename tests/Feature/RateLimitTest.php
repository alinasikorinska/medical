<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use App\Models\DoctorProfile;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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
}
