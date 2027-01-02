<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DoctorTimeOff;
use App\Models\User;
use Carbon\Carbon;

class DoctorAvailabilityService
{
    public function getAvailableSlots(User $doctor, string $date, ?int $excludeAppointmentId = null): array
    {
        $profile = $doctor->doctorProfile;
        if (!$profile || !is_array($profile->working_days)) {
            return [];
        }

        try {
            $selectedDate = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (\Throwable $e) {
            return [];
        }

        $dayName = $selectedDate->format('l');
        if (!isset($profile->working_days[$dayName])) {
            return [];
        }

        [$startStr, $endStr] = $this->parseWorkingWindow($profile->working_days[$dayName]);
        if (!$startStr || !$endStr) {
            return [];
        }

        $slotDurationMinutes = max((int) ($profile->slot_duration_minutes ?? 30), 5);
        $workStart = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$startStr}");
        $workEnd = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$endStr}");
        if ($workEnd->lte($workStart)) {
            return [];
        }

        $bookedIntervals = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $date)
            ->where('status', '!=', 'cancelled')
            ->when($excludeAppointmentId, function ($q) use ($excludeAppointmentId) {
                $q->where('id', '!=', $excludeAppointmentId);
            })
            ->get(['appointment_date'])
            ->map(function ($appointment) use ($slotDurationMinutes) {
                $start = Carbon::parse($appointment->appointment_date);
                return [
                    'start' => $start,
                    'end' => $start->copy()->addMinutes($slotDurationMinutes),
                ];
            })
            ->all();

        $timeOffIntervals = $this->getApprovedTimeOffIntervals((int) $profile->id, $selectedDate);
        $now = Carbon::now();
        $slots = [];

        for ($cursor = $workStart->copy(); $cursor->copy()->addMinutes($slotDurationMinutes)->lte($workEnd); $cursor->addMinutes($slotDurationMinutes)) {
            $slotStart = $cursor->copy();
            $slotEnd = $slotStart->copy()->addMinutes($slotDurationMinutes);

            // Already passed, whether earlier today or on a past date.
            if ($slotStart->lte($now)) {
                continue;
            }

            if ($this->overlapsAny($slotStart, $slotEnd, $bookedIntervals)) {
                continue;
            }

            if ($this->overlapsAny($slotStart, $slotEnd, $timeOffIntervals)) {
                continue;
            }

            $slots[] = $slotStart->format('H:i');
        }

        return $slots;
    }

    public function getBlockedDates(User $doctor, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $profile = $doctor->doctorProfile;
        if (!$profile || !is_array($profile->working_days) || empty($profile->working_days)) {
            return [];
        }

        $fromDate = ($from ? $from->copy() : Carbon::today())->startOfDay();
        $toDate = ($to ? $to->copy() : Carbon::today()->addMonths(6))->endOfDay();
        if ($toDate->lt($fromDate)) {
            return [];
        }

        $timeOffRanges = DoctorTimeOff::where('doctor_profile_id', $profile->id)
            ->where('status', 'approved')
            ->where('start_at', '<=', $toDate)
            ->where('end_at', '>=', $fromDate)
            ->orderBy('start_at')
            ->get(['start_at', 'end_at']);

        $blocked = [];
        $cursor = $fromDate->copy()->startOfDay();
        $lastDay = $toDate->copy()->startOfDay();

        while ($cursor->lte($lastDay)) {
            $dayName = $cursor->format('l');
            $workingRange = $profile->working_days[$dayName] ?? null;
            [$startStr, $endStr] = $this->parseWorkingWindow($workingRange);

            if ($startStr && $endStr) {
                $workStart = Carbon::createFromFormat('Y-m-d H:i', $cursor->format('Y-m-d') . ' ' . $startStr);
                $workEnd = Carbon::createFromFormat('Y-m-d H:i', $cursor->format('Y-m-d') . ' ' . $endStr);

                foreach ($timeOffRanges as $range) {
                    $leaveStart = Carbon::parse($range->start_at);
                    $leaveEnd = Carbon::parse($range->end_at);

                    // Date is disabled only when approved leave covers the full working window.
                    if ($leaveStart->lte($workStart) && $leaveEnd->gte($workEnd)) {
                        $blocked[$cursor->format('Y-m-d')] = true;
                        break;
                    }
                }
            }

            $cursor->addDay();
        }

        return array_keys($blocked);
    }

    private function parseWorkingWindow(mixed $workingRange): array
    {
        if (!is_string($workingRange) || !str_contains($workingRange, '-')) {
            return [null, null];
        }

        [$start, $end] = explode('-', $workingRange, 2);
        $start = trim($start);
        $end = trim($end);

        return [$start !== '' ? $start : null, $end !== '' ? $end : null];
    }

    private function getApprovedTimeOffIntervals(int $doctorProfileId, Carbon $selectedDate): array
    {
        $dayStart = $selectedDate->copy()->startOfDay();
        $dayEnd = $selectedDate->copy()->endOfDay();

        return DoctorTimeOff::where('doctor_profile_id', $doctorProfileId)
            ->where('status', 'approved')
            ->where('start_at', '<=', $dayEnd)
            ->where('end_at', '>=', $dayStart)
            ->get(['start_at', 'end_at'])
            ->map(function ($leave) {
                return [
                    'start' => Carbon::parse($leave->start_at),
                    'end' => Carbon::parse($leave->end_at),
                ];
            })
            ->all();
    }

    private function overlapsAny(Carbon $start, Carbon $end, array $intervals): bool
    {
        foreach ($intervals as $interval) {
            if (!isset($interval['start'], $interval['end'])) {
                continue;
            }

            if ($this->rangesOverlap($start, $end, $interval['start'], $interval['end'])) {
                return true;
            }
        }

        return false;
    }

    private function rangesOverlap(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): bool
    {
        return $aStart->lt($bEnd) && $bStart->lt($aEnd);
    }
}
