<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\User;
use App\Services\DoctorAvailabilityService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The booking controllers check availability first and insert afterwards. Two requests that
 * arrive at the same moment can both pass the check, so the check alone can't stop a double
 * booking. These tests prove that the database now refuses the second booking.
 */
class DoubleBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private string $monday;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->doctor = User::factory()->doctor()->create();
        DoctorProfile::create([
            'user_id' => $this->doctor->id,
            'slot_duration_minutes' => 30,
            'working_days' => ['Monday' => '09:00-11:00'],
        ]);

        $this->monday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');
    }

    private function makeAppointment(array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'doctor_id' => $this->doctor->id,
            'full_name' => 'First Patient',
            'email' => 'first@example.test',
            'phone' => '+380671234567',
            'appointment_date' => "{$this->monday} 09:30:00",
            'status' => 'created',
        ], $overrides));
    }

    public function test_database_refuses_a_second_active_appointment_in_the_same_slot(): void
    {
        $this->makeAppointment();

        $this->expectException(UniqueConstraintViolationException::class);

        $this->makeAppointment(['email' => 'second@example.test']);
    }

    public function test_a_cancelled_appointment_does_not_block_the_slot(): void
    {
        $this->makeAppointment(['status' => 'cancelled']);

        $second = $this->makeAppointment(['email' => 'second@example.test']);

        $this->assertTrue($second->exists);
        $this->assertDatabaseCount('appointments', 2);
    }

    public function test_cancelling_through_the_app_frees_the_slot_in_the_database(): void
    {
        $patient = User::factory()->create();
        $first = $this->makeAppointment(['user_id' => $patient->id, 'email' => $patient->email]);

        $this->actingAs($patient)->post(route('appointments.cancel', $first));

        $this->assertNull($first->fresh()->active_slot);
        $this->assertTrue($this->makeAppointment(['email' => 'second@example.test'])->exists);
    }

    public function test_booking_with_a_stale_availability_check_gets_an_error_not_a_duplicate(): void
    {
        // Another patient's booking is already saved for 09:30...
        $this->makeAppointment();

        // ...but this request's availability check ran a moment before that, so it still
        // thinks 09:30 is free. We fake the service to replay exactly that race.
        $this->mock(DoctorAvailabilityService::class)
            ->shouldReceive('getAvailableSlots')
            ->andReturn(['09:00', '09:30', '10:00', '10:30']);

        $this->from(route('doctor.profile', $this->doctor->id))
            ->post(route('appointments.book', $this->doctor->id), [
                'patient_name' => 'Second Patient',
                'patient_email' => 'second@example.test',
                'patient_phone' => '+380 67 765 4321',
                'appointment_date' => $this->monday,
                'appointment_time' => '09:30',
            ])
            ->assertRedirect(route('doctor.profile', $this->doctor->id))
            ->assertSessionHasErrors('appointment_time');

        $this->assertDatabaseCount('appointments', 1);
        Mail::assertNothingSent();
    }

    public function test_admin_cannot_reactivate_a_cancelled_appointment_into_a_taken_slot(): void
    {
        // This one needs no fake: the admin form only re-checks availability when the
        // doctor, date or time changes, so changing just the status skipped the check.
        $cancelled = $this->makeAppointment(['status' => 'cancelled']);
        $this->makeAppointment(['email' => 'second@example.test']);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.appointments'))
            ->post(route('admin.appointments.update', $cancelled), [
                'doctor_id' => $this->doctor->id,
                'status' => 'confirmed',
            ])
            ->assertSessionHasErrors('appointment_time');

        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }
}
