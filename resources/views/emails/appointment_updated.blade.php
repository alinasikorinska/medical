<div style="font-family: sans-serif; line-height: 1.6; color: #333;">
    <h2>Appointment Updated</h2>
    <p>An appointment has been modified by admin.</p>

    <h3 style="margin-bottom: 6px;">Updated Data</h3>
    <ul>
        <li><strong>Appointment ID:</strong> #{{ $details['appointment_id'] }}</li>
        <li><strong>Doctor:</strong> Dr. {{ $details['doctor_name'] }}</li>
        <li><strong>Patient:</strong> {{ $details['patient_name'] }}</li>
        <li><strong>Date:</strong> {{ $details['date'] }}</li>
        <li><strong>Time:</strong> {{ $details['time'] }}</li>
        <li><strong>Status:</strong> {{ $details['status'] }}</li>
    </ul>

    <h3 style="margin-bottom: 6px;">Previous Data</h3>
    <ul>
        <li><strong>Doctor:</strong> {{ $details['old_doctor_name'] }}</li>
        <li><strong>Date:</strong> {{ $details['old_date'] }}</li>
        <li><strong>Time:</strong> {{ $details['old_time'] }}</li>
        <li><strong>Status:</strong> {{ $details['old_status'] }}</li>
    </ul>

    <p><strong>Patient Contact:</strong> {{ $details['patient_email'] }} | {{ $details['patient_phone'] }}</p>
    <hr>
    <p>This is an automated notification from {{ config('app.name') }}.</p>
</div>
