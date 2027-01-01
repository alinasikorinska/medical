<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Who can and can't do each action. The rules live in app/Policies,
 * and the admin, superadmin and doctor middleware guard the panels.
 * Cancelling appointments is covered in AppointmentBookingTest, posting reviews in ReviewTest.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function review(): Review
    {
        $doctor = User::factory()->doctor()->create();
        DoctorProfile::create(['user_id' => $doctor->id, 'working_days' => []]);

        return Review::create([
            'doctor_id' => $doctor->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 2,
            'comment' => 'Long wait.',
            'status' => 'visible',
        ]);
    }

    private function ticket(?User $owner = null, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'user_id' => ($owner ?? User::factory()->create())->id,
            'subject' => 'Question',
            'status' => 'open',
        ], $overrides));
    }

    private function appointment(User $doctor): Appointment
    {
        return Appointment::create([
            'doctor_id' => $doctor->id,
            'full_name' => 'Patient',
            'email' => 'patient@example.test',
            'phone' => '+380671234567',
            'appointment_date' => now()->addDay(),
            'status' => 'confirmed',
        ]);
    }

    // Reviews

    /** @return array<string, array{string, bool}> */
    public static function reviewModerators(): array
    {
        return [
            'patient' => ['patient', false],
            'doctor' => ['doctor', false],
            'admin' => ['admin', true],
            'super-admin' => ['super-admin', true],
        ];
    }

    #[DataProvider('reviewModerators')]
    public function test_only_admins_and_super_admins_can_moderate_reviews(string $role, bool $allowed): void
    {
        $review = $this->review();
        $user = $this->userWithRole($role);

        $response = $this->actingAs($user)->post(route('reviews.status', $review), [
            'status' => 'hidden',
            'moderation_reason' => 'Off topic',
        ]);

        $allowed ? $response->assertRedirect()->assertSessionHas('success') : $response->assertForbidden();
        $this->assertSame($allowed ? 'hidden' : 'visible', $review->fresh()->status);
        $this->assertSame($allowed ? $user->id : null, $review->fresh()->moderated_by);
    }

    /** @return array<string, array{string, bool}> */
    public static function reviewDeleters(): array
    {
        return [
            'patient' => ['patient', false],
            'doctor' => ['doctor', false],
            'admin' => ['admin', false],
            'super-admin' => ['super-admin', true],
        ];
    }

    #[DataProvider('reviewDeleters')]
    public function test_only_super_admins_can_delete_reviews(string $role, bool $allowed): void
    {
        $review = $this->review();

        $response = $this->actingAs($this->userWithRole($role))->post(route('reviews.delete', $review));

        $allowed ? $response->assertRedirect()->assertSessionHas('success') : $response->assertForbidden();
        $this->assertDatabaseCount('reviews', $allowed ? 0 : 1);
    }

    public function test_review_author_cannot_moderate_or_delete_their_own_review(): void
    {
        $review = $this->review();

        $this->actingAs($review->user)->post(route('reviews.status', $review), ['status' => 'hidden'])->assertForbidden();
        $this->actingAs($review->user)->post(route('reviews.delete', $review))->assertForbidden();
    }

    public function test_a_user_who_may_not_moderate_gets_403_even_with_invalid_data(): void
    {
        $this->actingAs($this->userWithRole('patient'))
            ->post(route('reviews.status', $this->review()), ['status' => 'nonsense'])
            ->assertForbidden();
    }

    public function test_a_non_patient_gets_the_review_warning_even_with_invalid_data(): void
    {
        $doctor = User::factory()->doctor()->create();

        $this->actingAs($this->userWithRole('admin'))
            ->from(route('doctor.profile', $doctor->id))
            ->post(route('reviews.store', $doctor->id), [])
            ->assertRedirect(route('doctor.profile', $doctor->id))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('warning', 'Only patients can leave reviews.');
    }

    /** @return array<string, array{?string, bool, bool}> */
    public static function reviewControls(): array
    {
        return [
            'guest' => [null, false, false],
            'patient' => ['patient', false, false],
            'doctor' => ['doctor', false, false],
            'admin' => ['admin', true, false],
            'super-admin' => ['super-admin', true, true],
        ];
    }

    #[DataProvider('reviewControls')]
    public function test_doctor_page_shows_review_controls_by_role(?string $role, bool $moderate, bool $delete): void
    {
        $review = $this->review();
        $review->update(['status' => 'hidden']);
        if ($role) {
            $this->actingAs($this->userWithRole($role));
        }

        $response = $this->get(route('doctor.profile', $review->doctor_id))->assertOk();

        // Hidden reviews are listed for moderators only.
        $moderate ? $response->assertSee('Long wait.') : $response->assertDontSee('Long wait.');
        $moderate ? $response->assertSee('Update Review') : $response->assertDontSee('Update Review');
        $delete ? $response->assertSee('Delete Permanently') : $response->assertDontSee('Delete Permanently');
    }

    // Support tickets

    /** @return array<string, array{string, bool}> */
    public static function otherTicketUsers(): array
    {
        return [
            'another patient' => ['patient', false],
            'doctor' => ['doctor', false],
            'admin' => ['admin', true],
            'super-admin' => ['super-admin', true],
        ];
    }

    #[DataProvider('otherTicketUsers')]
    public function test_who_can_read_and_answer_someone_elses_ticket(string $role, bool $allowed): void
    {
        $ticket = $this->ticket();
        $status = $allowed ? 200 : 403;
        $user = $this->userWithRole($role);
        $this->actingAs($user);

        $this->getJson(route('tickets.thread', $ticket))->assertStatus($status);
        $this->getJson(route('messages.fetch.ticket', $ticket))->assertStatus($status);
        $this->postJson(route('messages.store'), ['ticket_id' => $ticket->id, 'body' => 'Hello'])->assertStatus($status);

        $this->assertDatabaseCount('messages', $allowed ? 1 : 0);
        // Staff who answer take the ticket over.
        $this->assertSame($allowed ? $user->id : null, $ticket->fresh()->admin_id);
    }

    public function test_patient_can_read_answer_and_close_their_own_ticket(): void
    {
        $patient = $this->userWithRole('patient');
        $ticket = $this->ticket($patient);
        $this->actingAs($patient);

        $this->getJson(route('tickets.thread', $ticket))->assertOk();
        $this->getJson(route('messages.fetch.ticket', $ticket))->assertOk();
        $this->postJson(route('messages.store'), ['ticket_id' => $ticket->id, 'body' => 'Hello'])->assertOk();
        $this->assertNull($ticket->fresh()->admin_id);

        $this->postJson(route('tickets.close', $ticket))->assertOk();
        $this->assertSame('resolved', $ticket->fresh()->status);
    }

    #[DataProvider('otherTicketUsers')]
    public function test_only_the_owner_can_use_the_patient_close_route(string $role): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->userWithRole($role))->postJson(route('tickets.close', $ticket))->assertForbidden();

        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_only_the_current_assignee_can_unassign_a_ticket(): void
    {
        $assignee = $this->userWithRole('admin');
        $otherAdmin = $this->userWithRole('admin');
        $ticket = $this->ticket(null, ['admin_id' => $assignee->id]);
        $message = 'Only current assignee can unassign this ticket.';

        $this->actingAs($otherAdmin)->postJson(route('admin.messages.unassign', $ticket))
            ->assertForbidden()
            ->assertExactJson(['status' => 'error', 'message' => $message]);
        $this->actingAs($otherAdmin)->post(route('admin.messages.unassign', $ticket))
            ->assertRedirect()
            ->assertSessionHasErrors(['ticket' => $message]);
        $this->assertSame($assignee->id, $ticket->fresh()->admin_id);

        $this->actingAs($assignee)->postJson(route('admin.messages.unassign', $ticket))->assertOk();
        $this->assertNull($ticket->fresh()->admin_id);
    }

    public function test_admin_inbox_shows_assign_or_unassign_depending_on_the_assignee(): void
    {
        $assignee = $this->userWithRole('admin');
        $ticket = $this->ticket(null, ['admin_id' => $assignee->id]);
        $classOf = function (User $admin, string $formId) use ($ticket): string {
            $html = $this->actingAs($admin)->get(route('admin.messages', ['ticket' => $ticket->id]))->assertOk()->getContent();
            $this->assertSame(1, preg_match('/<form id="'.$formId.'"[^>]*class="([^"]*)"/', $html, $match));

            return $match[1];
        };

        $this->assertSame('hidden', $classOf($assignee, 'admin-assign-form'));
        $this->assertSame('', $classOf($assignee, 'admin-unassign-form'));

        $otherAdmin = $this->userWithRole('admin');
        $this->assertSame('', $classOf($otherAdmin, 'admin-assign-form'));
        $this->assertSame('hidden', $classOf($otherAdmin, 'admin-unassign-form'));
    }

    // Profiles and appointments

    /** @return array<string, array{string, bool}> */
    public static function patientProfileUsers(): array
    {
        return [
            'patient' => ['patient', true],
            'doctor' => ['doctor', false],
            'admin' => ['admin', false],
            'super-admin' => ['super-admin', false],
        ];
    }

    #[DataProvider('patientProfileUsers')]
    public function test_only_patients_can_use_the_patient_profile_form(string $role, bool $allowed): void
    {
        $user = $this->userWithRole($role);

        $response = $this->actingAs($user)->post(route('dashboard.profile.update'), [
            'name' => 'Changed',
            'surname' => 'Name',
            'phone' => '+380501112233',
        ]);

        $allowed ? $response->assertRedirect(route('dashboard')) : $response->assertForbidden();
        $this->assertSame($allowed, $user->fresh()->name === 'Changed');
    }

    public function test_patient_dashboard_shows_the_profile_tab(): void
    {
        $this->actingAs($this->userWithRole('patient'))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Update Profile');
    }

    public function test_doctor_can_comment_only_on_their_own_appointments(): void
    {
        $doctor = $this->userWithRole('doctor');
        $appointment = $this->appointment($doctor);

        $this->actingAs($this->userWithRole('doctor'))
            ->post(route('doctor.appointments.comment', $appointment), ['doctor_comments' => 'Not mine'])
            ->assertForbidden();
        $this->assertNull($appointment->fresh()->doctor_comments);

        $this->actingAs($doctor)
            ->post(route('doctor.appointments.comment', $appointment), ['doctor_comments' => 'Rest'])
            ->assertSessionHas('success');
        $this->assertSame('Rest', $appointment->fresh()->doctor_comments);
    }

    // Panels

    /** @return array<string, array{string, string}> */
    public static function panels(): array
    {
        $cases = [];
        foreach (['admin' => 'admin', 'super-admin' => 'superadmin', 'doctor' => 'doctor'] as $owner => $panel) {
            foreach (['patient', 'doctor', 'admin', 'super-admin'] as $role) {
                $cases["{$role} on {$panel} panel"] = [$role, $panel, $role === $owner];
            }
        }

        return $cases;
    }

    #[DataProvider('panels')]
    public function test_each_panel_is_open_to_its_own_role_only(string $role, string $panel, bool $allowed): void
    {
        $response = $this->actingAs($this->userWithRole($role))->get(route("{$panel}.dashboard"));

        $allowed ? $response->assertOk() : $response->assertRedirect('/')->assertSessionHas('error');
    }

    /** @return array<string, array{string, string}> */
    public static function panelWrites(): array
    {
        return [
            'admin creates appointment' => ['admin.appointments.store', 'admin'],
            'admin bulk deletes appointments' => ['admin.appointments.bulk-delete', 'admin'],
            'admin updates profile' => ['admin.profile.update', 'admin'],
            'super-admin creates doctor' => ['superadmin.doctors.store', 'super-admin'],
            'super-admin creates admin' => ['superadmin.admins.store', 'super-admin'],
            'super-admin updates settings' => ['superadmin.settings.update', 'super-admin'],
            'super-admin updates profile' => ['superadmin.profile.update', 'super-admin'],
            'doctor updates profile' => ['doctor.settings.update', 'doctor'],
        ];
    }

    #[DataProvider('panelWrites')]
    public function test_panel_forms_turn_other_roles_away_before_validating(string $route, string $owner): void
    {
        foreach (array_diff(['patient', 'doctor', 'admin', 'super-admin'], [$owner]) as $role) {
            $this->actingAs($this->userWithRole($role))->post(route($route), [])
                ->assertRedirect('/')
                ->assertSessionHas('error')
                ->assertSessionHasNoErrors();
        }

        $this->actingAs($this->userWithRole($owner))->post(route($route), [])->assertSessionHasErrors();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $review = $this->review();
        $ticket = $this->ticket();

        foreach ([
            route('reviews.status', $review),
            route('reviews.delete', $review),
            route('messages.store'),
            route('tickets.close', $ticket),
            route('dashboard.profile.update'),
            route('admin.appointments.store'),
            route('superadmin.doctors.store'),
            route('doctor.settings.update'),
        ] as $url) {
            $this->post($url)->assertRedirect(route('login'));
        }
    }

    public function test_super_admin_doctor_and_admin_routes_404_for_users_with_another_role(): void
    {
        $patient = $this->userWithRole('patient');
        $doctor = $this->userWithRole('doctor');
        $admin = $this->userWithRole('admin');
        $this->actingAs($this->userWithRole('super-admin'));

        // Empty data on purpose: the role of the target is checked before the form.
        foreach ([$patient, $admin] as $notDoctor) {
            $this->post(route('superadmin.doctors.update', $notDoctor), [])->assertNotFound();
            $this->post(route('superadmin.doctors.delete', $notDoctor))->assertNotFound();
        }
        foreach ([$patient, $doctor] as $notAdmin) {
            $this->post(route('superadmin.admins.update', $notAdmin), [])->assertNotFound();
            $this->post(route('superadmin.admins.delete', $notAdmin))->assertNotFound();
        }
        $this->assertDatabaseCount('users', 4);

        $this->post(route('superadmin.doctors.delete', $doctor))->assertSessionHas('success');
        $this->post(route('superadmin.admins.delete', $admin))->assertSessionHas('success');
        $this->assertDatabaseCount('users', 2);
    }
}
