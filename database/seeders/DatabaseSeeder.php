<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\DoctorTimeOff;
use App\Models\Message;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Specialty;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $now = now();

        // Core settings shown across homepage/footer/contact logic.
        Setting::updateOrCreate(['key' => 'clinic_name'], ['value' => 'MediCare Demo Clinic']);
        Setting::updateOrCreate(['key' => 'contact_email'], ['value' => 'medical.localclinic@gmail.com']);
        Setting::updateOrCreate(['key' => 'contact_phone'], ['value' => '+1 (555) 010-2026']);
        Setting::updateOrCreate(['key' => 'clinic_description'], ['value' => 'Demo medical platform for appointments and support tickets.']);

        // Staff accounts.
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@medical.local'],
            [
                'name' => 'Alina',
                'surname' => 'Root',
                'phone' => '+15550000001',
                'role' => 'super-admin',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $adminOne = User::updateOrCreate(
            ['email' => 'admin1@medical.local'],
            [
                'name' => 'Maya',
                'surname' => 'Stone',
                'phone' => '+15550000002',
                'role' => 'admin',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $adminTwo = User::updateOrCreate(
            ['email' => 'admin2@medical.local'],
            [
                'name' => 'Noah',
                'surname' => 'Miller',
                'phone' => '+15550000003',
                'role' => 'admin',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        // Doctor accounts + profiles.
        $doctorOne = User::updateOrCreate(
            ['email' => 'doctor1@medical.local'],
            [
                'name' => 'Sarah',
                'surname' => 'Connor',
                'phone' => '+15550000011',
                'role' => 'doctor',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $doctorTwo = User::updateOrCreate(
            ['email' => 'doctor2@medical.local'],
            [
                'name' => 'James',
                'surname' => 'Wilson',
                'phone' => '+15550000012',
                'role' => 'doctor',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $doctorThree = User::updateOrCreate(
            ['email' => 'doctor3@medical.local'],
            [
                'name' => 'Elena',
                'surname' => 'Kovacs',
                'phone' => '+15550000013',
                'role' => 'doctor',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $profileOne = DoctorProfile::updateOrCreate(
            ['user_id' => $doctorOne->id],
            [
                'bio' => 'Cardiologist focused on preventive care and long-term heart health.',
                'experience_years' => 11,
                'price_per_visit' => 120.00,
                'slot_duration_minutes' => 30,
                'working_days' => [
                    'Monday' => '09:00-16:00',
                    'Tuesday' => '09:00-16:00',
                    'Wednesday' => '10:00-17:00',
                    'Friday' => '09:00-14:00',
                ],
            ]
        );

        $profileTwo = DoctorProfile::updateOrCreate(
            ['user_id' => $doctorTwo->id],
            [
                'bio' => 'General physician with emphasis on diagnostics and chronic conditions.',
                'experience_years' => 8,
                'price_per_visit' => 95.00,
                'slot_duration_minutes' => 20,
                'working_days' => [
                    'Monday' => '08:00-13:00',
                    'Thursday' => '12:00-19:00',
                    'Friday' => '10:00-18:00',
                    'Saturday' => '09:00-13:00',
                ],
            ]
        );

        $profileThree = DoctorProfile::updateOrCreate(
            ['user_id' => $doctorThree->id],
            [
                'bio' => 'Dermatologist treating both adult and pediatric skin conditions.',
                'experience_years' => 6,
                'price_per_visit' => 110.00,
                'slot_duration_minutes' => 45,
                'working_days' => [
                    'Tuesday' => '09:00-15:00',
                    'Wednesday' => '09:00-15:00',
                    'Thursday' => '09:00-15:00',
                ],
            ]
        );

        // Taxonomy.
        $specialties = collect([
            'Cardiology',
            'General Medicine',
            'Dermatology',
            'Pediatrics',
            'Neurology',
            'Orthopedics',
        ])->mapWithKeys(function (string $name) {
            $item = Specialty::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
            return [$name => $item];
        });

        $profileOne->specialties()->sync([
            $specialties['Cardiology']->id,
            $specialties['General Medicine']->id,
        ]);
        $profileTwo->specialties()->sync([
            $specialties['General Medicine']->id,
            $specialties['Pediatrics']->id,
        ]);
        $profileThree->specialties()->sync([
            $specialties['Dermatology']->id,
        ]);

        // Patient accounts.
        $patientOne = User::updateOrCreate(
            ['email' => 'patient1@medical.local'],
            [
                'name' => 'Diana',
                'surname' => 'Prince',
                'phone' => '+15550000101',
                'role' => 'patient',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $patientTwo = User::updateOrCreate(
            ['email' => 'patient2@medical.local'],
            [
                'name' => 'Peter',
                'surname' => 'Parker',
                'phone' => '+15550000102',
                'role' => 'patient',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        $patientThree = User::updateOrCreate(
            ['email' => 'patient3@medical.local'],
            [
                'name' => 'Bruce',
                'surname' => 'Wayne',
                'phone' => '+15550000103',
                'role' => 'patient',
                'password' => bcrypt('password123'),
                'email_verified_at' => $now,
            ]
        );

        // Appointments.
        Appointment::updateOrCreate(
            ['email' => $patientOne->email, 'doctor_id' => $doctorOne->id, 'appointment_date' => Carbon::now()->addDays(1)->setTime(10, 0)],
            [
                'user_id' => $patientOne->id,
                'full_name' => "{$patientOne->name} {$patientOne->surname}",
                'phone' => $patientOne->phone,
                'status' => 'confirmed',
                'notes' => 'Recurring chest discomfort after exercise.',
            ]
        );

        Appointment::updateOrCreate(
            ['email' => $patientTwo->email, 'doctor_id' => $doctorTwo->id, 'appointment_date' => Carbon::now()->addDays(2)->setTime(12, 20)],
            [
                'user_id' => $patientTwo->id,
                'full_name' => "{$patientTwo->name} {$patientTwo->surname}",
                'phone' => $patientTwo->phone,
                'status' => 'pending',
                'notes' => 'Needs general check-up and blood panel.',
            ]
        );

        Appointment::updateOrCreate(
            ['email' => $patientThree->email, 'doctor_id' => $doctorThree->id, 'appointment_date' => Carbon::now()->subDays(2)->setTime(9, 0)],
            [
                'user_id' => $patientThree->id,
                'full_name' => "{$patientThree->name} {$patientThree->surname}",
                'phone' => $patientThree->phone,
                'status' => 'cancelled',
                'notes' => 'Skin irritation on forearms.',
                'doctor_comments' => 'Patient requested cancellation by phone.',
            ]
        );

        // Reviews.
        Review::updateOrCreate(
            ['doctor_id' => $doctorOne->id, 'user_id' => $patientOne->id],
            [
                'rating' => 5,
                'comment' => 'Very attentive and clear explanations.',
                'status' => 'visible',
                'moderated_by' => null,
                'moderation_reason' => null,
            ]
        );

        Review::updateOrCreate(
            ['doctor_id' => $doctorTwo->id, 'user_id' => $patientTwo->id],
            [
                'rating' => 4,
                'comment' => 'Good consultation, waiting time was a bit long.',
                'status' => 'visible',
                'moderated_by' => null,
                'moderation_reason' => null,
            ]
        );

        Review::updateOrCreate(
            ['doctor_id' => $doctorThree->id, 'user_id' => $patientThree->id],
            [
                'rating' => 2,
                'comment' => 'This sample review is hidden for moderation demo.',
                'status' => 'hidden',
                'moderated_by' => $adminOne->id,
                'moderation_reason' => 'Hidden as demo moderation record.',
            ]
        );

        // Time-off requests demo.
        DoctorTimeOff::updateOrCreate(
            ['doctor_profile_id' => $profileOne->id, 'start_at' => Carbon::now()->addDays(7)->setTime(9, 0)],
            [
                'end_at' => Carbon::now()->addDays(7)->setTime(13, 0),
                'type' => 'day_off',
                'reason' => 'Medical conference attendance.',
                'status' => 'approved',
                'approved_by' => $superAdmin->id,
            ]
        );

        DoctorTimeOff::updateOrCreate(
            ['doctor_profile_id' => $profileTwo->id, 'start_at' => Carbon::now()->addDays(4)->setTime(8, 0)],
            [
                'end_at' => Carbon::now()->addDays(5)->setTime(18, 0),
                'type' => 'sick_leave',
                'reason' => 'Flu recovery.',
                'status' => 'pending',
                'approved_by' => null,
            ]
        );

        // Tickets + messages demo.
        $ticketOpen = Ticket::updateOrCreate(
            ['user_id' => $patientOne->id, 'subject' => 'Need to reschedule tomorrow visit'],
            ['admin_id' => $adminOne->id, 'status' => 'ongoing']
        );

        $ticketUnassigned = Ticket::updateOrCreate(
            ['user_id' => $patientTwo->id, 'subject' => 'Question about billing and invoice'],
            ['admin_id' => null, 'status' => 'open']
        );

        $ticketResolved = Ticket::updateOrCreate(
            ['user_id' => $patientThree->id, 'subject' => 'Prescription copy request'],
            ['admin_id' => $adminTwo->id, 'status' => 'resolved']
        );

        Message::updateOrCreate(
            ['ticket_id' => $ticketOpen->id, 'sender_id' => $patientOne->id, 'body' => 'Hi, I need to move my appointment to Friday.'],
            ['receiver_id' => $adminOne->id, 'is_read' => true]
        );
        Message::updateOrCreate(
            ['ticket_id' => $ticketOpen->id, 'sender_id' => $adminOne->id, 'body' => 'Sure, I can help with that. Which time works for you?'],
            ['receiver_id' => $patientOne->id, 'is_read' => false]
        );
        Message::updateOrCreate(
            ['ticket_id' => $ticketUnassigned->id, 'sender_id' => $patientTwo->id, 'body' => 'Could you send me the payment details?'],
            ['receiver_id' => null, 'is_read' => false]
        );
        Message::updateOrCreate(
            ['ticket_id' => $ticketResolved->id, 'sender_id' => $patientThree->id, 'body' => 'Can I get my prescription PDF?'],
            ['receiver_id' => $adminTwo->id, 'is_read' => true]
        );
        Message::updateOrCreate(
            ['ticket_id' => $ticketResolved->id, 'sender_id' => $adminTwo->id, 'body' => 'Sent to your email. Let us know if you need anything else.'],
            ['receiver_id' => $patientThree->id, 'is_read' => true]
        );
    }
}
