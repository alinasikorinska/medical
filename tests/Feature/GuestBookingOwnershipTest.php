<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * A guest booking belongs to the account with the same email, but only once that
 * account has proven it owns the address.
 */
class GuestBookingOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->doctor = User::factory()->doctor()->create();
        DoctorProfile::create(['user_id' => $this->doctor->id, 'working_days' => ['Monday' => '09:00-11:00']]);
    }

    private function appointment(array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'user_id' => null,
            'doctor_id' => $this->doctor->id,
            'full_name' => 'Guest',
            'email' => 'guest@example.test',
            'phone' => '+380671234567',
            'appointment_date' => now()->addDays(3),
            'status' => 'created',
        ], $overrides));
    }

    public function test_an_unverified_account_cannot_cancel_a_guest_booking_with_its_email(): void
    {
        $account = User::factory()->unverified()->create(['email' => 'guest@example.test']);
        $appointment = $this->appointment();

        $this->actingAs($account)->post(route('appointments.cancel', $appointment))
            ->assertSessionHas('warning', 'You cannot cancel this appointment.');
        $this->assertSame('created', $appointment->fresh()->status);
        $this->assertNull($appointment->fresh()->user_id);

        // Once the email is verified, the booking is theirs.
        $account->markEmailAsVerified();
        $this->actingAs($account)->post(route('appointments.cancel', $appointment))->assertSessionHas('success');
        $this->assertSame('cancelled', $appointment->fresh()->status);
    }

    public function test_an_unverified_account_cannot_review_after_someone_elses_guest_visit(): void
    {
        $account = User::factory()->unverified()->create(['email' => 'guest@example.test']);
        $this->appointment(['appointment_date' => now()->subDays(3)]);

        $this->actingAs($account)
            ->post(route('reviews.store', $this->doctor->id), ['rating' => 1, 'comment' => 'Fake'])
            ->assertSessionHas('warning', 'You can review this doctor after your appointment.');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_an_unverified_account_can_still_cancel_a_booking_it_made_itself(): void
    {
        $account = User::factory()->unverified()->create();
        $appointment = $this->appointment(['user_id' => $account->id, 'email' => $account->email]);

        $this->actingAs($account)->post(route('appointments.cancel', $appointment))->assertSessionHas('success');
        $this->assertSame('cancelled', $appointment->fresh()->status);
    }
}
