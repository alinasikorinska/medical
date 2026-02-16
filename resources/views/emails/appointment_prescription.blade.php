<div style="font-family: sans-serif; line-height: 1.6; color: #333;">
    <h2>Your Final Prescription / Doctor Note</h2>
    <p>Hello {{ $details['patient_name'] ?? 'Patient' }},</p>
    <p>Your doctor added or updated notes for your appointment.</p>

    <ul>
        <li><strong>Appointment ID:</strong> #{{ $details['appointment_id'] }}</li>
        <li><strong>Doctor:</strong> Dr. {{ $details['doctor_name'] }}</li>
        <li><strong>Date:</strong> {{ $details['date'] }}</li>
        <li><strong>Time:</strong> {{ $details['time'] }}</li>
    </ul>

    <p><strong>Doctor note / prescription:</strong></p>
    <div style="background:#f6f8fa;border:1px solid #e5e7eb;border-radius:8px;padding:12px;">
        {{ $details['doctor_comments'] }}
    </div>

    <p style="margin-top:16px;">This is an automated notification from {{ config('app.name') }}.</p>
</div>
