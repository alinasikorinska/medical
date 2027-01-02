<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The doctor's page says why a booking or review was refused and keeps what was typed.
 */
class DoctorPageErrorsTest extends TestCase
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

    private function appointment(array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'doctor_id' => $this->doctor->id,
            'full_name' => 'Someone Else',
            'email' => 'else@example.test',
            'phone' => '+380671234567',
            'appointment_date' => "{$this->monday} 09:30",
            'status' => 'created',
        ], $overrides));
    }

    /** Posts from the doctor's page and returns the page shown afterwards. */
    private function submit(string $url, array $data)
    {
        return $this->followingRedirects()
            ->from(route('doctor.profile', $this->doctor->id))
            ->post($url, $data)
            ->assertOk();
    }

    private function booking(array $overrides = []): array
    {
        return array_merge([
            'patient_name' => 'Olena Test',
            'patient_email' => 'olena@example.test',
            'patient_phone' => '+380 67 999 8877',
            'notes' => 'First visit',
            'appointment_date' => $this->monday,
            'appointment_time' => '09:30',
        ], $overrides);
    }

    public function test_booking_a_taken_slot_shows_the_error_and_keeps_the_typed_details(): void
    {
        $this->appointment();

        $this->submit(route('appointments.book', $this->doctor->id), $this->booking())
            ->assertSee('Selected slot is not available anymore. Please pick another one.')
            ->assertSee('value="Olena Test"', false)
            ->assertSee('value="olena@example.test"', false)
            ->assertSee('value="+380 67 999 8877"', false)
            ->assertSee('First visit')
            ->assertSee('value="' . $this->monday . '"', false)
            ->assertSee('data-old-time="09:30"', false)
            // The page script scrolls to this, because on a phone the form is far down the page.
            ->assertSee('data-flash-message role="alert"', false);
    }

    public static function bookingFields(): array
    {
        return array_map(fn ($field) => [$field], [
            'patient_name', 'patient_email', 'patient_phone', 'notes', 'appointment_date', 'appointment_time',
        ]);
    }

    #[DataProvider('bookingFields')]
    public function test_a_booking_field_sent_as_a_list_does_not_break_the_page(string $field): void
    {
        $this->withoutExceptionHandling([ValidationException::class]);

        $this->submit(route('appointments.book', $this->doctor->id), $this->booking([$field => ['x']]))
            ->assertSee('role="alert"', false)
            ->assertSee($field === 'patient_name' ? 'value="olena@example.test"' : 'value="Olena Test"', false);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_review_fields_sent_as_a_list_do_not_break_the_page(): void
    {
        $this->withoutExceptionHandling([ValidationException::class]);
        $patient = User::factory()->create();
        $this->appointment(['user_id' => $patient->id, 'appointment_date' => now()->subDays(3)]);
        $review = Review::create([
            'user_id' => User::factory()->create()->id,
            'doctor_id' => $this->doctor->id,
            'rating' => 4,
            'comment' => 'Good',
            'status' => 'visible',
        ]);

        $this->actingAs($patient)
            ->submit(route('reviews.store', $this->doctor->id), ['rating' => ['5'], 'comment' => ['x']])
            ->assertSee('The comment field must be a string.');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->submit(route('reviews.status', $review), ['status' => 'hidden', 'moderation_reason' => ['x']])
            ->assertSee('The moderation reason field must be a string.');
    }

    public function test_every_booking_validation_error_is_shown(): void
    {
        $this->submit(route('appointments.book', $this->doctor->id), $this->booking(['patient_email' => 'nope', 'patient_phone' => 'abc']))
            ->assertSee('The patient email field must be a valid email address.')
            ->assertSee('The patient phone field must be at least 7 characters.')
            ->assertSee('value="Olena Test"', false);
    }

    public function test_a_rejected_review_shows_the_error_and_keeps_the_rating_and_comment(): void
    {
        $patient = User::factory()->create();
        $this->appointment(['user_id' => $patient->id, 'email' => $patient->email, 'appointment_date' => now()->subDays(3)]);
        $comment = 'Too long ' . str_repeat('a', 500);

        $this->actingAs($patient)
            ->submit(route('reviews.store', $this->doctor->id), ['rating' => 2, 'comment' => $comment])
            ->assertSee('The comment field must not be greater than 500 characters.')
            ->assertSee($comment)
            ->assertSeeInOrder(['value="2"', 'selected', '2 Stars'], false);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_a_rejected_review_moderation_shows_the_error(): void
    {
        $review = Review::create([
            'user_id' => User::factory()->create()->id,
            'doctor_id' => $this->doctor->id,
            'rating' => 4,
            'comment' => 'Good',
            'status' => 'visible',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->submit(route('reviews.status', $review), ['status' => 'hidden', 'moderation_reason' => str_repeat('a', 501)])
            ->assertSee('The moderation reason field must not be greater than 500 characters.');
    }

    public function test_the_page_shows_no_error_box_before_anything_is_sent(): void
    {
        $this->get(route('doctor.profile', $this->doctor->id))->assertOk()->assertDontSee('role="alert"', false);
    }
}
