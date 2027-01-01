<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\DoctorTimeOff;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Forms validated by the classes in app/Http/Requests: bad input is refused with
 * the right message, and good input still gets saved.
 */
class FormRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);

        return $user;
    }

    private function person(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Iryna',
            'surname' => 'Bondar',
            'email' => 'iryna@example.test',
            'phone' => '+380501112233',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ], $overrides);
    }

    private function doctorForm(array $overrides = []): array
    {
        return array_merge($this->person(), [
            'experience_years' => 5,
            'price_per_visit' => 700,
            'slot_duration_minutes' => 30,
            'working_days' => ['Monday'],
            'day_start' => ['Monday' => '09:00'],
            'day_end' => ['Monday' => '17:00'],
        ], $overrides);
    }

    public function test_super_admin_can_create_a_doctor(): void
    {
        $this->actingAsRole('super-admin');

        $this->post(route('superadmin.doctors.store'), $this->doctorForm(['new_specialty_name' => 'Cardiology']))
            ->assertRedirect(route('superadmin.doctors'))
            ->assertSessionHas('success');

        $doctor = User::where('email', 'iryna@example.test')->firstOrFail();
        $this->assertSame('doctor', $doctor->role);
        $this->assertSame(['Monday' => '09:00-17:00'], $doctor->doctorProfile->working_days);
        $this->assertSame('Cardiology', $doctor->doctorProfile->specialties->first()->name);
    }

    public function test_doctor_form_messages(): void
    {
        $this->actingAsRole('super-admin');
        $taken = User::factory()->create();

        $this->post(route('superadmin.doctors.store'), [])->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'password' => 'The password field is required.',
            'working_days' => 'The working days field is required.',
        ]);
        $this->post(route('superadmin.doctors.store'), $this->doctorForm(['email' => $taken->email, 'phone' => $taken->phone]))
            ->assertSessionHasErrors([
                'email' => 'The email has already been taken.',
                'phone' => 'The phone has already been taken.',
            ]);
        $this->post(route('superadmin.doctors.store'), $this->doctorForm(['day_end' => ['Monday' => '08:00']]))
            ->assertSessionHasErrors(['working_days' => 'End time must be later than start time for Monday.']);

        $this->assertSame(0, User::where('role', 'doctor')->count());
    }

    public function test_updating_a_doctor_keeps_their_own_email_and_password_but_not_someone_elses(): void
    {
        $this->actingAsRole('super-admin');
        $doctor = User::factory()->doctor()->create();
        $other = User::factory()->create();
        $form = $this->doctorForm(['email' => $doctor->email, 'phone' => $doctor->phone, 'password' => '', 'password_confirmation' => '']);

        $this->post(route('superadmin.doctors.update', $doctor), $form)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame('Iryna', $doctor->fresh()->name);
        $this->assertTrue(Hash::check('password', $doctor->fresh()->password));

        $this->post(route('superadmin.doctors.update', $doctor), array_merge($form, ['email' => $other->email, 'phone' => $other->phone]))
            ->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_super_admin_can_create_and_update_an_admin(): void
    {
        $this->actingAsRole('super-admin');

        $this->post(route('superadmin.admins.store'), $this->person(['password_confirmation' => 'different']))
            ->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);
        $this->post(route('superadmin.admins.store'), $this->person())->assertSessionHas('success');
        $admin = User::where('email', 'iryna@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);

        $this->post(route('superadmin.admins.update', $admin), $this->person(['name' => 'Olha', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Olha', $admin->fresh()->name);
        $this->assertTrue(Hash::check('secret-pass', $admin->fresh()->password));

        $this->post(route('superadmin.admins.update', $admin), $this->person(['email' => User::factory()->create()->email]))
            ->assertSessionHasErrors('email');
    }

    public function test_each_role_can_save_its_own_profile_without_changing_the_phone(): void
    {
        foreach (['admin' => 'admin.profile.update', 'super-admin' => 'superadmin.profile.update', 'patient' => 'dashboard.profile.update'] as $role => $route) {
            $user = $this->actingAsRole($role);
            $form = ['name' => 'Updated', 'surname' => 'Person', 'phone' => $user->phone, 'email' => $user->email];

            $this->post(route($route), $form)->assertSessionHasNoErrors()->assertSessionHas('success');
            $this->assertSame('Updated', $user->fresh()->name);

            $this->post(route($route), array_merge($form, ['phone' => User::factory()->create()->phone]))
                ->assertSessionHasErrors(['phone' => 'The phone has already been taken.']);
        }
    }

    public function test_admin_profile_form_ignores_role_and_email(): void
    {
        $admin = $this->actingAsRole('admin');
        $email = $admin->email;

        $this->post(route('admin.profile.update'), [
            'name' => 'Updated', 'surname' => 'Person', 'phone' => $admin->phone,
            'role' => 'super-admin', 'email' => 'new@example.test',
        ])->assertSessionHasNoErrors();

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame($email, $admin->fresh()->email);
    }

    public function test_settings_form(): void
    {
        $this->actingAsRole('super-admin');

        $this->post(route('superadmin.settings.update'), ['clinic_name' => 'Clinic', 'contact_email' => 'nope', 'contact_phone' => 'abc'])
            ->assertSessionHasErrors(['contact_email', 'contact_phone']);
        $this->post(route('superadmin.settings.update'), ['clinic_name' => 'Clinic', 'contact_email' => 'clinic@example.test', 'contact_phone' => '+380441112233'])
            ->assertSessionHas('success');

        $this->assertSame('Clinic', Setting::where('key', 'clinic_name')->value('value'));
    }

    public function test_time_off_status_form(): void
    {
        $superAdmin = $this->actingAsRole('super-admin');
        $profile = DoctorProfile::create(['user_id' => User::factory()->doctor()->create()->id]);
        $timeOff = DoctorTimeOff::create(['doctor_profile_id' => $profile->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDays(2)]);

        $this->post(route('superadmin.timeoff.status', $timeOff), ['status' => 'maybe'])
            ->assertSessionHasErrors(['status' => 'The selected status is invalid.']);
        $this->post(route('superadmin.timeoff.status', $timeOff), ['status' => 'approved'])->assertSessionHas('success');

        $this->assertSame($superAdmin->id, $timeOff->fresh()->approved_by);
    }

    public function test_admin_appointment_forms(): void
    {
        $this->actingAsRole('admin');
        $appointment = Appointment::create([
            'doctor_id' => User::factory()->doctor()->create()->id,
            'full_name' => 'Patient',
            'email' => 'patient@example.test',
            'phone' => '+380671234567',
            'appointment_date' => now()->addDay(),
            'status' => 'created',
        ]);

        $this->post(route('admin.appointments.store'), ['status' => 'unknown'])
            ->assertSessionHasErrors(['full_name', 'email', 'phone', 'doctor_id', 'appointment_date', 'appointment_time', 'status']);

        $this->post(route('admin.appointments.update', $appointment), ['doctor_id' => $appointment->doctor_id])
            ->assertSessionHasErrors(['status' => 'The status field is required.']);
        $this->post(route('admin.appointments.update', $appointment), ['doctor_id' => $appointment->doctor_id, 'status' => 'confirmed'])
            ->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $appointment->fresh()->status);

        $this->post(route('admin.appointments.bulk-delete'), ['appointment_ids' => [999999]])
            ->assertSessionHasErrors('appointment_ids.0');
        $this->post(route('admin.appointments.bulk-delete'), ['appointment_ids' => [$appointment->id]])
            ->assertSessionHas('success', '1 appointment(s) deleted.');
    }

    public function test_admin_reply_and_patient_message_need_a_body(): void
    {
        $patient = User::factory()->create();
        $ticket = Ticket::create(['user_id' => $patient->id]);

        $this->actingAsRole('admin');
        $this->postJson(route('admin.messages.reply', $ticket), [])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson(route('admin.messages.reply', $ticket), ['body' => 'Hi'])->assertOk();

        $this->actingAs($patient);
        $this->postJson(route('messages.store'), ['ticket_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body', 'ticket_id']);
        $this->postJson(route('messages.store'), ['body' => 'A new question', 'force_new' => true])->assertOk();

        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_doctor_time_off_without_a_profile_reports_that_first(): void
    {
        $this->actingAsRole('doctor');

        $this->from(route('doctor.dashboard'))->post(route('doctor.timeoff.store'), ['reason' => 'Trip'])
            ->assertRedirect(route('doctor.dashboard'))
            ->assertSessionHasErrors(['time_off' => 'Doctor profile is missing.'])
            ->assertSessionDoesntHaveErrors('type')
            ->assertSessionHasInput('reason', 'Trip');
    }

    public function test_doctor_time_off_form(): void
    {
        $doctor = $this->actingAsRole('doctor');
        $date = now()->addWeek()->startOfDay();
        DoctorProfile::create(['user_id' => $doctor->id, 'working_days' => [$date->format('l') => '09:00-17:00']]);
        $form = ['type' => 'day_off', 'start_at' => $date->copy()->setTime(9, 0)->toDateTimeString(), 'end_at' => $date->copy()->setTime(12, 0)->toDateTimeString()];

        $this->post(route('doctor.timeoff.store'), array_merge($form, ['end_at' => $form['start_at']]))
            ->assertSessionHasErrors(['end_at' => 'The end at field must be a date after start at.']);
        $this->post(route('doctor.timeoff.store'), $form)->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('doctor_time_off', ['type' => 'day_off', 'status' => 'pending']);
    }

    public function test_doctor_profile_form(): void
    {
        $doctor = $this->actingAsRole('doctor');
        $form = ['name' => 'Updated', 'surname' => 'Doctor', 'phone' => $doctor->phone, 'experience_years' => 7, 'price_per_visit' => 500, 'slot_duration_minutes' => 20];

        $this->post(route('doctor.settings.update'), array_merge($form, ['experience_years' => 99]))
            ->assertSessionHasErrors('experience_years');
        $this->post(route('doctor.settings.update'), $form)->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(7, (int) $doctor->fresh()->doctorProfile->experience_years);
    }

    public function test_invalid_contact_form_goes_back_with_a_warning_and_the_input(): void
    {
        $this->from(route('home'))->post(route('contact.send'), ['name' => 'Olena', 'email' => 'nope'])
            ->assertRedirect(route('home'))
            ->assertSessionHasNoErrors()
            ->assertSessionHasInput('name', 'Olena')
            ->assertSessionHas('warning', 'Message could not be sent right now. Please try again in a moment.');
    }
}
