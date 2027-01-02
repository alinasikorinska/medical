<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Nobody can book a date or time that has already passed. A past appointment counts
 * as a visit, so a backdated booking would also unlock reviews.
 */
class PastBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        // A Wednesday at 12:00, so there are past and future slots on the same day.
        $this->travelTo(Carbon::parse('2027-03-10 12:00'));
        $this->doctor = User::factory()->doctor()->create();
        DoctorProfile::create([
            'user_id' => $this->doctor->id,
            'slot_duration_minutes' => 60,
            'working_days' => ['Monday' => '09:00-11:00', 'Wednesday' => '11:00-14:00'],
        ]);
    }

    private function book(string $date, string $time)
    {
        return $this->from(route('doctor.profile', $this->doctor->id))
            ->post(route('appointments.book', $this->doctor->id), [
                'patient_name' => 'Olena Test',
                'patient_email' => 'olena@example.test',
                'patient_phone' => '+380671234567',
                'appointment_date' => $date,
                'appointment_time' => $time,
            ]);
    }

    public function test_patient_cannot_book_a_past_date_to_unlock_reviews(): void
    {
        $patient = User::factory()->create();

        $this->actingAs($patient)->book('2027-03-08', '09:00')
            ->assertSessionHasErrors(['appointment_date' => 'You cannot choose a past date.']);

        $this->assertDatabaseCount('appointments', 0);
        $this->assertFalse($patient->hasVisited($this->doctor));
    }

    public function test_today_can_be_booked_but_only_for_a_time_still_to_come(): void
    {
        $this->book('2027-03-10', '11:00')->assertSessionHasErrors('appointment_time');
        $this->assertDatabaseCount('appointments', 0);

        $this->book('2027-03-10', '13:00')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_admin_cannot_create_an_appointment_on_a_past_date(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $form = [
            'full_name' => 'Patient',
            'email' => 'patient@example.test',
            'phone' => '+380671234567',
            'doctor_id' => $this->doctor->id,
            'appointment_date' => '2027-03-08',
            'appointment_time' => '09:00',
            'status' => 'confirmed',
        ];

        $this->post(route('admin.appointments.store'), $form)
            ->assertSessionHasErrors(['appointment_date' => 'You cannot choose a past date.']);
        $this->assertDatabaseCount('appointments', 0);

        $this->post(route('admin.appointments.store'), array_merge($form, ['appointment_date' => '2027-03-15']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_slots_endpoint_lists_no_slots_for_a_past_date(): void
    {
        $this->getJson("/doctors/{$this->doctor->id}/slots?date=2027-03-08")->assertOk()->assertExactJson([]);
        $this->getJson("/doctors/{$this->doctor->id}/slots?date=2027-03-10")->assertExactJson(['13:00']);
    }

    public function test_admin_can_still_change_the_status_of_a_past_appointment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $appointment = Appointment::create([
            'doctor_id' => $this->doctor->id,
            'full_name' => 'Patient',
            'email' => 'patient@example.test',
            'phone' => '+380671234567',
            'appointment_date' => '2027-03-08 09:00',
            'status' => 'created',
        ]);

        $this->post(route('admin.appointments.update', $appointment), [
            'doctor_id' => $this->doctor->id,
            'appointment_date' => '2027-03-08',
            'appointment_time' => '09:00',
            'status' => 'confirmed',
        ])->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $appointment->fresh()->status);
    }
}
