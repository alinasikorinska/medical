<div style="font-family: sans-serif; line-height: 1.6; color: #333;">
    <h2>New Doctor Time-Off Request</h2>
    <p>A doctor submitted a time-off request:</p>
    <ul>
        <li><strong>Doctor:</strong> Dr. {{ $details['doctor_name'] }}</li>
        <li><strong>Type:</strong> {{ $details['type'] }}</li>
        <li><strong>Start:</strong> {{ $details['start_at'] }}</li>
        <li><strong>End:</strong> {{ $details['end_at'] }}</li>
        <li><strong>Status:</strong> {{ $details['status'] }}</li>
        @if(!empty($details['reason']))
            <li><strong>Reason:</strong> {{ $details['reason'] }}</li>
        @endif
    </ul>
    <hr>
    <p>This is an automated notification from {{ config('app.name') }}.</p>
</div>

