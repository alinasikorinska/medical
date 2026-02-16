<div style="font-family: sans-serif; line-height: 1.6; color: #333;">
    <h2>Appointment Details</h2>
    <p>A new appointment has been scheduled:</p>
    <ul>
        <li><strong>Doctor:</strong> Dr. {{ $details['doctor_name'] }}</li>
        <li><strong>Patient:</strong> {{ $details['patient_name'] }}</li>
        <li><strong>Date:</strong> {{ $details['date'] }}</li>
        <li><strong>Time:</strong> {{ $details['time'] }}</li>
        @if(!empty($details['notes']))
            <li><strong>Notes / Complaints:</strong> {{ $details['notes'] }}</li>
        @endif
    </ul>
    <p><strong>Patient Contact:</strong> {{ $details['patient_email'] }} | {{ $details['patient_phone'] }}</p>
    <hr>
    <p>This is an automated notification from {{ config('app.name') }}.</p>
</div>
