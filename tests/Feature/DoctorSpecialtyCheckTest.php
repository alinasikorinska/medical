<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A bad "+ New Specialty" name on the super-admin doctor forms must stop the save
 * before anything is written.
 */
class DoctorSpecialtyCheckTest extends TestCase
{
    use RefreshDatabase;

    private string $disk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->disk = (string) config('filesystems.avatar_disk', 'public');
        Storage::fake($this->disk);
        $this->actingAs(User::factory()->create(['role' => 'super-admin']));
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Iryna',
            'surname' => 'Bondar',
            'email' => 'iryna@example.test',
            'phone' => '+380501112233',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'bio' => 'New bio',
            'experience_years' => 5,
            'price_per_visit' => 700,
            'slot_duration_minutes' => 30,
            'working_days' => ['Monday'],
            'day_start' => ['Monday' => '09:00'],
            'day_end' => ['Monday' => '17:00'],
            'use_new_specialty' => '1',
        ], $overrides);
    }

    public static function badNames(): array
    {
        return [
            'empty' => ['', 'Please enter a new specialty name or uncheck + new specialty.'],
            'only symbols' => ['???', 'Invalid specialty name.'],
        ];
    }

    #[DataProvider('badNames')]
    public function test_add_doctor_saves_nothing_when_the_new_specialty_name_is_bad(string $name, string $message): void
    {
        $this->post(route('superadmin.doctors.store'), $this->form([
            'new_specialty_name' => $name,
            'profile_picture' => UploadedFile::fake()->create('new.jpg', 10, 'image/jpeg'),
        ]))->assertSessionHasErrors(['new_specialty_name' => $message]);

        $this->assertDatabaseMissing('users', ['email' => 'iryna@example.test']);
        $this->assertDatabaseCount('doctor_profiles', 0);
        $this->assertDatabaseCount('specialties', 0);
        $this->assertSame([], Storage::disk($this->disk)->allFiles());

        // The corrected form goes through with the same email.
        $this->post(route('superadmin.doctors.store'), $this->form(['new_specialty_name' => 'Cardiology']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $doctor = User::where('email', 'iryna@example.test')->firstOrFail();
        $this->assertSame(['Cardiology'], $doctor->doctorProfile->specialties->pluck('name')->all());
    }

    #[DataProvider('badNames')]
    public function test_edit_doctor_saves_nothing_when_the_new_specialty_name_is_bad(string $name, string $message): void
    {
        Storage::disk($this->disk)->put('avatars/old.jpg', 'old');
        $specialty = Specialty::create(['name' => 'Neurology', 'slug' => 'neurology']);
        $doctor = User::factory()->doctor()->create(['profile_picture' => 'avatars/old.jpg']);
        $profile = DoctorProfile::create([
            'user_id' => $doctor->id,
            'bio' => 'Old bio',
            'working_days' => ['Friday' => '09:00-11:00'],
        ]);
        $profile->specialties()->sync([$specialty->id]);
        $userBefore = $doctor->fresh()->getAttributes();
        $profileBefore = $profile->fresh()->getAttributes();

        $this->post(route('superadmin.doctors.update', $doctor), $this->form([
            'new_specialty_name' => $name,
            'profile_picture' => UploadedFile::fake()->create('new.jpg', 10, 'image/jpeg'),
        ]))->assertSessionHasErrors(['new_specialty_name' => $message]);

        $this->assertSame($userBefore, $doctor->fresh()->getAttributes());
        $this->assertSame($profileBefore, $profile->fresh()->getAttributes());
        $this->assertSame([$specialty->id], $profile->specialties()->pluck('specialties.id')->all());
        $this->assertDatabaseCount('specialties', 1);
        $this->assertSame(['avatars/old.jpg'], Storage::disk($this->disk)->allFiles());

        // The corrected form is saved.
        $this->post(route('superadmin.doctors.update', $doctor), $this->form(['new_specialty_name' => 'Cardiology']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame('Iryna', $doctor->fresh()->name);
        $this->assertSame(['Cardiology'], $profile->specialties()->pluck('name')->all());
    }
}
