<div style="font-family: sans-serif; line-height: 1.6; color: #333;">
    <h2>Time-Off Request {{ ucfirst($details['status']) }}</h2>
    <p>Hello Dr. {{ $details['doctor_name'] }},</p>
    <p>Your time-off request has been updated.</p>
    <ul>
        <li><strong>Type:</strong> {{ $details['type'] }}</li>
        <li><strong>Start:</strong> {{ $details['start_at'] }}</li>
        <li><strong>End:</strong> {{ $details['end_at'] }}</li>
        <li><strong>Status:</strong> {{ ucfirst($details['status']) }}</li>
        @if(!empty($details['reason']))
            <li><strong>Original Reason:</strong> {{ $details['reason'] }}</li>
        @endif
        @if(!empty($details['approved_by']))
            <li><strong>Reviewed By:</strong> {{ $details['approved_by'] }}</li>
        @endif
    </ul>
    <hr>
    <p>This is an automated notification from {{ config('app.name') }}.</p>
</div>

