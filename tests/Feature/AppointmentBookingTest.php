<?php

namespace Tests\Feature;

use App\Mail\AppointmentBookedMail;
use App\Mail\AppointmentCancelledMail;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\DoctorTimeOff;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Feature tests for the patient booking flow:
 * available slots, booking an appointment and cancelling it.
 */
class AppointmentBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    /** A Monday in the future, so slots are never filtered out as "already passed". */
    private string $monday;

    protected function setUp(): void
    {
        parent::setUp();

        // Never send real emails from tests. Mail::fake() records them so we can assert on them.
        Mail::fake();

        Setting::create(['key' => 'contact_email', 'value' => 'clinic@example.test']);

        // A doctor who works Monday 09:00-11:00 in 30-minute slots: 09:00, 09:30, 10:00, 10:30.
        $this->doctor = User::factory()->doctor()->create();
        DoctorProfile::create([
            'user_id' => $this->doctor->id,
            'slot_duration_minutes' => 30,
            'working_days' => ['Monday' => '09:00-11:00'],
        ]);

        $this->monday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');
    }

    /** Valid booking form data. Each test overrides only the field it cares about. */
    private function bookingData(array $overrides = []): array
    {
        return array_merge([
            'patient_name' => 'Olena Test',
            'patient_email' => 'olena@example.test',
            'patient_phone' => '+380 67 123 4567',
            'notes' => 'First visit',
            'appointment_date' => $this->monday,
            'appointment_time' => '09:30',
        ], $overrides);
    }

    private function book(array $overrides = [], ?int $doctorId = null)
    {
        $doctorId ??= $this->doctor->id;

        return $this->from(route('doctor.profile', $doctorId))
            ->post(route('appointments.book', $doctorId), $this->bookingData($overrides));
    }

    // ---- Available slots endpoint --------------------------------------------

    public function test_slots_endpoint_lists_every_slot_inside_working_hours(): void
    {
        $this->getJson("/doctors/{$this->doctor->id}/slots?date={$this->monday}")
            ->assertOk()
            ->assertExactJson(['09:00', '09:30', '10:00', '10:30']);
    }

    public function test_slots_endpoint_returns_nothing_on_a_day_off(): void
    {
        $tuesday = Carbon::parse($this->monday)->addDay()->format('Y-m-d');

        $this->getJson("/doctors/{$this->doctor->id}/slots?date={$tuesday}")
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_slots_endpoint_returns_nothing_for_a_user_who_is_not_a_doctor(): void
    {
        $patient = User::factory()->create();

        $this->getJson("/doctors/{$patient->id}/slots?date={$this->monday}")
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_approved_time_off_removes_the_slots_it_covers(): void
    {
        DoctorTimeOff::create([
            'doctor_profile_id' => $this->doctor->doctorProfile->id,
            'type' => 'day_off',
            'start_at' => "{$this->monday} 09:00:00",
            'end_at' => "{$this->monday} 10:00:00",
            'status' => 'approved',
        ]);

        $this->getJson("/doctors/{$this->doctor->id}/slots?date={$this->monday}")
            ->assertExactJson(['10:00', '10:30']);
    }

    public function test_pending_time_off_does_not_block_slots(): void
    {
        DoctorTimeOff::create([
            'doctor_profile_id' => $this->doctor->doctorProfile->id,
            'type' => 'vacation',
            'start_at' => "{$this->monday} 00:00:00",
            'end_at' => "{$this->monday} 23:59:59",
            'status' => 'pending',
        ]);

        $this->getJson("/doctors/{$this->doctor->id}/slots?date={$this->monday}")
            ->assertExactJson(['09:00', '09:30', '10:00', '10:30']);
    }

    // ---- Booking -------------------------------------------------------------

    public function test_logged_in_patient_can_book_a_free_slot(): void
    {
        $patient = User::factory()->create();

        $this->actingAs($patient)
            ->book()
            ->assertRedirect(route('doctor.profile', $this->doctor->id))
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'user_id' => $patient->id,
            'doctor_id' => $this->doctor->id,
            'email' => 'olena@example.test',
            'status' => 'created',
        ]);
        $this->assertSame(
            "{$this->monday} 09:30",
            Appointment::first()->appointment_date->format('Y-m-d H:i')
        );
    }

    public function test_booking_emails_both_the_clinic_and_the_patient(): void
    {
        $this->actingAs(User::factory()->create())->book();

        Mail::assertSent(AppointmentBookedMail::class, fn ($mail) => $mail->hasTo('clinic@example.test'));
        Mail::assertSent(AppointmentBookedMail::class, fn ($mail) => $mail->hasTo('olena@example.test'));
    }

    public function test_guest_can_book_and_the_appointment_has_no_user(): void
    {
        // The booking route has no auth middleware, so guests can book. This test documents that.
        $this->book()->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'user_id' => null,
            'email' => 'olena@example.test',
        ]);
    }

    public function test_a_slot_cannot_be_booked_twice(): void
    {
        $this->book()->assertSessionHas('success');

        $this->book(['patient_email' => 'second@example.test'])
            ->assertSessionHasErrors('appointment_time');

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_a_booked_slot_disappears_from_the_slots_endpoint(): void
    {
        $this->book();

        $this->getJson("/doctors/{$this->doctor->id}/slots?date={$this->monday}")
            ->assertExactJson(['09:00', '10:00', '10:30']);
    }

    public function test_time_outside_working_hours_is_rejected(): void
    {
        $this->book(['appointment_time' => '15:00'])
            ->assertSessionHasErrors('appointment_time');

        $this->assertDatabaseCount('appointments', 0);
        Mail::assertNothingSent();
    }

    public function test_booking_a_user_who_is_not_a_doctor_is_rejected(): void
    {
        $patient = User::factory()->create();

        $this->book([], $patient->id)->assertSessionHasErrors('doctor');

        $this->assertDatabaseCount('appointments', 0);
    }

    /**
     * Each row is one invalid input. A data provider runs the same test once per row,
     * which keeps the validation rules covered without copy-pasting tests.
     */
    public static function invalidBookingProvider(): array
    {
        return [
            'missing name' => ['patient_name', ''],
            'invalid email' => ['patient_email', 'not-an-email'],
            'phone with letters' => ['patient_phone', 'call me maybe'],
            'phone too short' => ['patient_phone', '123'],
            'time not HH:MM' => ['appointment_time', '9.30am'],
            'missing date' => ['appointment_date', ''],
        ];
    }

    #[DataProvider('invalidBookingProvider')]
    public function test_invalid_booking_data_is_rejected(string $field, string $value): void
    {
        $this->book([$field => $value])->assertSessionHasErrors($field);

        $this->assertDatabaseCount('appointments', 0);
    }

    // ---- Cancelling ------------------------------------------------------------

    private function makeAppointment(?User $patient, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'user_id' => $patient?->id,
            'doctor_id' => $this->doctor->id,
            'full_name' => 'Olena Test',
            'email' => $patient?->email ?? 'guest@example.test',
            'phone' => '+380671234567',
            'appointment_date' => "{$this->monday} 09:00:00",
            'status' => 'created',
        ], $overrides));
    }

    public function test_patient_can_cancel_their_own_appointment(): void
    {
        $patient = User::factory()->create();
        $appointment = $this->makeAppointment($patient);

        $this->actingAs($patient)
            ->post(route('appointments.cancel', $appointment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $appointment->fresh()->status);
        Mail::assertSent(AppointmentCancelledMail::class, fn ($mail) => $mail->hasTo($patient->email));
    }

    public function test_cancelling_frees_the_slot_again(): void
    {
        $patient = User::factory()->create();
        $appointment = $this->makeAppointment($patient);

        $this->actingAs($patient)->post(route('appointments.cancel', $appointment));

        $this->getJson("/doctors/{$this->doctor->id}/slots?date={$this->monday}")
            ->assertExactJson(['09:00', '09:30', '10:00', '10:30']);
    }

    public function test_patient_cannot_cancel_someone_elses_appointment(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $appointment = $this->makeAppointment($owner);

        $this->actingAs($stranger)
            ->post(route('appointments.cancel', $appointment))
            ->assertSessionHas('warning');

        $this->assertSame('created', $appointment->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_guest_booking_can_be_cancelled_by_the_user_with_the_same_email(): void
    {
        // Bookings made as a guest have no user_id, so the controller matches them by email instead.
        $patient = User::factory()->create(['email' => 'guest@example.test']);
        $appointment = $this->makeAppointment(null);

        $this->actingAs($patient)->post(route('appointments.cancel', $appointment));

        $appointment->refresh();
        $this->assertSame('cancelled', $appointment->status);
        $this->assertSame($patient->id, $appointment->user_id);
    }

    public function test_guest_cannot_cancel_and_is_sent_to_login(): void
    {
        $appointment = $this->makeAppointment(User::factory()->create());

        $this->post(route('appointments.cancel', $appointment))
            ->assertRedirect(route('login'));

        $this->assertSame('created', $appointment->fresh()->status);
    }
}
