<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\Specialty;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The super-admin Doctors and Admins pages keep what was typed after a validation error,
 * and only in the form that was submitted.
 */
class SuperAdminFormInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'super-admin']));
    }

    private function doctor(Specialty $specialty): User
    {
        $doctor = User::factory()->doctor()->create();
        DoctorProfile::create([
            'user_id' => $doctor->id,
            'bio' => 'Saved bio',
            'experience_years' => 3,
            'price_per_visit' => 40,
            'slot_duration_minutes' => 30,
            'working_days' => ['Monday' => '09:00-11:00'],
        ])->specialties()->sync([$specialty->id]);

        return $doctor;
    }

    /** What the browser would submit from the form with this action. */
    private function formValues(string $html, string $action): array
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $xpath = new DOMXPath($dom);
        $form = $xpath->query("//form[@action='{$action}']")->item(0);
        $this->assertInstanceOf(DOMElement::class, $form, "No form for {$action}");

        $pairs = [];
        foreach ($xpath->query('.//input[@name] | .//textarea[@name]', $form) as $field) {
            $type = $field->getAttribute('type');
            if ($type === 'file' || ($type === 'checkbox' && !$field->hasAttribute('checked'))) {
                continue;
            }
            $value = $field->nodeName === 'textarea' ? $field->textContent : $field->getAttribute('value');
            $pairs[] = urlencode($field->getAttribute('name')) . '=' . urlencode($value);
        }
        parse_str(implode('&', $pairs), $values);
        unset($values['_token']);

        return $values;
    }

    /** Submits the form with changes that fail validation and returns the page shown afterwards. */
    private function submitInvalid(string $page, string $action, array $changes, string $errorField): array
    {
        $before = $this->formValues($this->get($page)->assertOk()->getContent(), $action);
        $sent = array_merge($before, $changes);

        $this->from($page)->post($action, $sent)->assertRedirect($page)->assertSessionHasErrors($errorField);
        $html = $this->get($page)->assertOk()->getContent();

        // Passwords are never sent back to the page.
        $expected = array_merge($sent, ['password' => '', 'password_confirmation' => '']);

        return [$html, $expected];
    }

    private function doctorChanges(Specialty $specialty): array
    {
        return [
            'name' => 'Typed',
            'surname' => "O'Name",
            'email' => 'typed@example.com',
            'phone' => '+380501112233',
            'password' => 'password123',
            'password_confirmation' => 'different123',
            'experience_years' => '12',
            'price_per_visit' => '75.50',
            'slot_duration_minutes' => '45',
            'bio' => 'Typed bio',
            'specialties' => [(string) $specialty->id],
            'use_new_specialty' => '1',
            'new_specialty_name' => 'Typed specialty',
            'working_days' => ['Tuesday', 'Friday'],
            'day_start' => ['Tuesday' => '10:15', 'Friday' => '08:30'],
            'day_end' => ['Tuesday' => '14:45', 'Friday' => '12:00'],
        ];
    }

    public function test_add_doctor_form_keeps_typed_values(): void
    {
        $saved = Specialty::create(['name' => 'Cardiology', 'slug' => 'cardiology']);
        $typed = Specialty::create(['name' => 'Neurology', 'slug' => 'neurology']);
        $doctor = $this->doctor($saved);
        $page = route('superadmin.doctors');
        $editAction = route('superadmin.doctors.update', $doctor->id);
        $editBefore = $this->formValues($this->get($page)->getContent(), $editAction);

        [$html, $expected] = $this->submitInvalid($page, route('superadmin.doctors.store'), $this->doctorChanges($typed), 'password');

        $this->assertFormKept($expected, $this->formValues($html, route('superadmin.doctors.store')));
        $this->assertEquals($editBefore, $this->formValues($html, $editAction));
    }

    public function test_edit_doctor_form_keeps_typed_values_without_touching_the_other_forms(): void
    {
        $saved = Specialty::create(['name' => 'Cardiology', 'slug' => 'cardiology']);
        $typed = Specialty::create(['name' => 'Neurology', 'slug' => 'neurology']);
        $doctor = $this->doctor($saved);
        $other = $this->doctor($saved);
        $page = route('superadmin.doctors');
        $action = route('superadmin.doctors.update', $doctor->id);
        $untouched = [route('superadmin.doctors.store'), route('superadmin.doctors.update', $other->id)];
        $html = $this->get($page)->getContent();
        $before = array_map(fn ($url) => $this->formValues($html, $url), $untouched);

        [$html, $expected] = $this->submitInvalid($page, $action, $this->doctorChanges($typed), 'password');

        $this->assertFormKept($expected, $this->formValues($html, $action));
        $this->assertEquals($before, array_map(fn ($url) => $this->formValues($html, $url), $untouched));
    }

    public function test_edit_doctor_form_keeps_unticked_boxes_unticked(): void
    {
        $doctor = $this->doctor(Specialty::create(['name' => 'Cardiology', 'slug' => 'cardiology']));
        $page = route('superadmin.doctors');
        $action = route('superadmin.doctors.update', $doctor->id);
        $sent = $this->formValues($this->get($page)->getContent(), $action);
        unset($sent['specialties'], $sent['working_days']);

        $this->from($page)->post($action, $sent)->assertSessionHasErrors('working_days');
        $after = $this->formValues($this->get($page)->getContent(), $action);

        $this->assertArrayNotHasKey('specialties', $after);
        $this->assertArrayNotHasKey('working_days', $after);
    }

    public function test_admin_forms_keep_typed_values_only_in_the_submitted_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $page = route('superadmin.admins');
        $add = route('superadmin.admins.store');
        $edit = route('superadmin.admins.update', $admin->id);
        $html = $this->get($page)->getContent();
        $before = [$add => $this->formValues($html, $add), $edit => $this->formValues($html, $edit)];
        $changes = [
            'name' => 'Typed',
            'surname' => "O'Name",
            'email' => 'typed@example.com',
            'phone' => '+380501112233',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ];

        foreach ([$add => $edit, $edit => $add] as $submitted => $untouched) {
            [$html, $expected] = $this->submitInvalid($page, $submitted, $changes, 'password');

            $this->assertFormKept($expected, $this->formValues($html, $submitted));
            $this->assertEquals($before[$untouched], $this->formValues($html, $untouched));
            $this->app['session']->forget(['_old_input', 'errors']);
        }
    }

    /** Times of days that were not submitted come back empty, so only compare what was sent. */
    private function assertFormKept(array $expected, array $actual): void
    {
        foreach ($expected as $name => $value) {
            $kept = $actual[$name] ?? null;
            $this->assertEquals($value, is_array($value) && is_array($kept) && !array_is_list($value)
                ? array_intersect_key($kept, $value)
                : $kept, "Field {$name}");
        }
    }
}
