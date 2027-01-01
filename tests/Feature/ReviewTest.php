<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rules for posting a review on a doctor's page.
 */
class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctor = User::factory()->doctor()->create();
        DoctorProfile::create([
            'user_id' => $this->doctor->id,
            'working_days' => ['Monday' => '09:00-11:00'],
        ]);
    }

    /** A past appointment with the doctor, which a patient needs before reviewing. */
    private function visit(User $patient, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'user_id' => $patient->id,
            'doctor_id' => $this->doctor->id,
            'full_name' => 'Patient',
            'email' => $patient->email,
            'phone' => '+380671234567',
            'appointment_date' => now()->subDays(3),
            'status' => 'confirmed',
        ], $overrides));
    }

    /** A patient who has already seen the doctor. */
    private function visitedPatient(): User
    {
        $patient = User::factory()->create();
        $this->visit($patient);

        return $patient;
    }

    private function postReview(User $author, int $doctorId, array $overrides = [])
    {
        return $this->actingAs($author)
            ->from(route('doctor.profile', $this->doctor->id))
            ->post(route('reviews.store', $doctorId), array_merge([
                'rating' => 5,
                'comment' => 'Very attentive.',
            ], $overrides));
    }

    public function test_patient_can_review_a_doctor(): void
    {
        $patient = $this->visitedPatient();

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'doctor_id' => $this->doctor->id,
            'user_id' => $patient->id,
            'rating' => 5,
            'status' => 'visible',
        ]);
    }

    public function test_patient_without_an_appointment_cannot_review(): void
    {
        $patient = User::factory()->create();

        $this->postReview($patient, $this->doctor->id)
            ->assertSessionHas('warning', 'You can review this doctor after your appointment.');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_an_upcoming_appointment_is_not_enough_to_review(): void
    {
        $patient = User::factory()->create();
        $this->visit($patient, ['appointment_date' => now()->addDays(2)]);

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('warning');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_a_cancelled_appointment_is_not_enough_to_review(): void
    {
        $patient = User::factory()->create();
        $this->visit($patient, ['status' => 'cancelled']);

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('warning');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_an_appointment_with_another_doctor_is_not_enough_to_review(): void
    {
        $patient = User::factory()->create();
        $otherDoctor = User::factory()->doctor()->create();
        $this->visit($patient, ['doctor_id' => $otherDoctor->id]);

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('warning');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_a_past_guest_booking_with_the_same_email_counts_as_a_visit(): void
    {
        $patient = User::factory()->create(['email' => 'olena@example.test']);
        $this->visit($patient, ['user_id' => null, 'email' => 'Olena@Example.test']);

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('success');
    }

    public function test_profile_page_shows_the_form_only_after_a_visit(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('doctor.profile', $this->doctor->id))
            ->assertSee('Reviews can be left by patients after an appointment')
            ->assertDontSee('Share your experience');

        $this->actingAs($this->visitedPatient())
            ->get(route('doctor.profile', $this->doctor->id))
            ->assertSee('Share your experience');
    }

    public function test_review_for_a_user_who_is_not_a_doctor_is_a_404(): void
    {
        $patient = User::factory()->create();
        $otherPatient = User::factory()->create();

        $this->postReview($patient, $otherPatient->id)->assertNotFound();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_review_for_a_missing_user_is_a_404(): void
    {
        $this->postReview(User::factory()->create(), 999999)->assertNotFound();
    }

    public function test_patient_can_only_review_a_doctor_once(): void
    {
        $patient = $this->visitedPatient();

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('success');
        $this->postReview($patient, $this->doctor->id, ['rating' => 1])->assertSessionHas('warning');

        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame(5, (int) Review::first()->rating);
    }

    public function test_a_hidden_review_still_counts_as_the_patients_one_review(): void
    {
        // The page only shows visible reviews, so a patient whose review was hidden by a
        // moderator sees the form again. The server must still refuse a second review.
        $patient = $this->visitedPatient();
        Review::create([
            'doctor_id' => $this->doctor->id,
            'user_id' => $patient->id,
            'rating' => 1,
            'comment' => 'Hidden by moderator.',
            'status' => 'hidden',
        ]);

        $this->postReview($patient, $this->doctor->id)->assertSessionHas('warning');

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_database_refuses_a_duplicate_review(): void
    {
        $patient = User::factory()->create();
        $row = ['doctor_id' => $this->doctor->id, 'user_id' => $patient->id, 'rating' => 4, 'comment' => 'x'];
        Review::create($row);

        $this->expectException(UniqueConstraintViolationException::class);

        Review::create($row);
    }

    public function test_doctors_and_admins_cannot_post_reviews(): void
    {
        $otherDoctor = User::factory()->doctor()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->postReview($otherDoctor, $this->doctor->id)->assertSessionHas('warning');
        $this->postReview($this->doctor, $this->doctor->id)->assertSessionHas('warning');
        $this->postReview($admin, $this->doctor->id)->assertSessionHas('warning');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_guest_cannot_post_a_review(): void
    {
        $this->post(route('reviews.store', $this->doctor->id), ['rating' => 5, 'comment' => 'Hi'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rating_must_be_between_1_and_5(): void
    {
        $patient = $this->visitedPatient();

        $this->postReview($patient, $this->doctor->id, ['rating' => 6])->assertSessionHasErrors('rating');
        $this->postReview($patient, $this->doctor->id, ['rating' => 0])->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_average_rating_is_zero_without_a_warning_when_every_review_is_hidden(): void
    {
        Review::create([
            'user_id' => $this->visitedPatient()->id,
            'doctor_id' => $this->doctor->id,
            'rating' => 5,
            'comment' => 'Hidden review',
            'status' => 'hidden',
        ]);

        // Laravel drops deprecation warnings while testing, so turn them into exceptions here.
        set_error_handler(function (int $level, string $message, string $file, int $line) {
            throw new \ErrorException($message, 0, $level, $file, $line);
        }, E_DEPRECATED);

        try {
            $average = $this->doctor->averageRating();
        } finally {
            restore_error_handler();
        }

        $this->assertEquals(0, $average);
        $this->get(route('doctor.profile', $this->doctor->id))->assertOk();
    }
}
