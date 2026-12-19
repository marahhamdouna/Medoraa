<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorLeave;
use App\Models\Practice;
use Carbon\Carbon;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DoctorSchedule
{
    public static function settings(Doctor $doctor, ?Practice $practice): array
    {
        $hours = $practice ? $practice->workingHours->map(fn ($h) => [
            'iso_weekday' => $h->iso_weekday, 'opens_at' => substr($h->opens_at, 0, 5), 'closes_at' => substr($h->closes_at, 0, 5),
        ])->all() : $doctor->direct_hours;
        $default = $practice ? ! $practice->hours_defined && ! $hours : $hours === null;

        return [
            'clinic_id' => $practice?->clinic_id,
            'name' => $practice?->clinic->name,
            'active' => ! $practice || ($practice->is_active && $practice->clinic->is_active),
            'duration' => $practice ? ($practice->duration_minutes ?? 30) : $doctor->direct_minutes,
            'default' => $default,
            'hours' => $default ? array_map(fn ($day) => ['iso_weekday' => $day, 'opens_at' => '09:00', 'closes_at' => '17:00'], range(1, 7)) : $hours,
        ];
    }

    private static function bookings(Builder $query, Carbon $from): Builder
    {
        return $query->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q->where('finishes_at', '>', $from)
                ->orWhere(fn ($q) => $q->whereNull('finishes_at')->where('starts_at', '>', $from->copy()->subMinutes(30))));
    }

    private static function bookingRange(Appointment $appointment): array
    {
        // Historical visits without an end time reserve 30 minutes.
        return [$appointment->starts_at, $appointment->finishes_at ?? $appointment->starts_at->copy()->addMinutes(30)];
    }

    public static function busy(Doctor $doctor, Carbon $from, Carbon $until, ?int $except = null)
    {
        $query = Appointment::where('doctor_id', $doctor->id)->where('starts_at', '<', $until)
            ->when($except, fn ($q) => $q->whereKeyNot($except));

        return self::bookings($query, $from)->get(['starts_at', 'finishes_at'])->map(self::bookingRange(...));
    }

    private static function intervalsOn(Carbon $day, array $settings): Generator
    {
        $duration = (int) $settings['duration'];
        if ($duration < 1) {
            return;
        }

        $shifts = array_filter($settings['hours'], fn ($shift) => (int) $shift['iso_weekday'] === $day->isoWeekday());
        usort($shifts, fn ($a, $b) => strcmp($a['opens_at'], $b['opens_at']));
        foreach ($shifts as $shift) {
            $end = $day->copy()->setTimeFromTimeString($shift['closes_at']);
            $start = $day->copy()->setTimeFromTimeString($shift['opens_at']);
            while (($finish = $start->copy()->addMinutes($duration))->lte($end)) {
                yield [$start, $finish];
                $start = $finish;
            }
        }
    }

    public static function available(Doctor $doctor, ?int $clinic, Carbon $date, ?int $except = null): array
    {
        $practice = $clinic ? $doctor->practices()->where('clinic_id', $clinic)->first() : null;
        if ($clinic !== null ? ! $practice : $doctor->practices()->exists()) {
            throw ValidationException::withMessages(['clinic_id' => __('admin.invalid_clinic')]);
        }
        $settings = self::settings($doctor, $practice);
        if (! $settings['active']) {
            throw ValidationException::withMessages(['clinic_id' => __('admin.invalid_clinic')]);
        }
        $day = $date->copy()->startOfDay();
        $next = $day->copy()->addDay();
        $busy = self::busy($doctor, $day, $next, $except);
        foreach ([$doctor->leaves(), $practice?->closures()] as $query) {
            if (! $query) {
                continue;
            }
            foreach ($query->where('starts_at', '<', $next)->where('ends_at', '>', $day)->get() as $block) {
                $busy->push([$block->starts_at, $block->ends_at]);
            }
        }

        $slots = [];
        foreach (self::intervalsOn($day, $settings) as [$start, $finish]) {
            if ($start->isFuture() && ! $busy->contains(fn ($range) => $start < $range[1] && $finish > $range[0])) {
                $slots[] = $start->format('H:i');
            }
        }
        sort($slots);

        return ['slots' => $slots, 'duration' => $settings['duration']];
    }

    /**
     * @param ModelCollection<int, Doctor> $doctors Directory doctors with practices_exists loaded.
     */
    public static function earliestForDirectory(ModelCollection $doctors, Carbon $from): array
    {
        if ($doctors->isEmpty()) {
            return [];
        }

        $ids = $doctors->modelKeys();
        $bookings = self::bookings(Appointment::whereIntegerInRaw('doctor_id', $ids), $from)
            ->get(['doctor_id', 'starts_at', 'finishes_at'])->groupBy('doctor_id');
        $leaves = DoctorLeave::whereIntegerInRaw('doctor_id', $ids)->where('ends_at', '>', $from)
            ->get(['doctor_id', 'starts_at', 'ends_at'])->groupBy('doctor_id');
        $practices = Practice::whereIntegerInRaw('doctor_id', $ids)->where('is_active', true)
            ->whereHas('clinic', fn ($query) => $query->where('is_active', true))
            ->with(['clinic:id,name,is_active', 'workingHours', 'closures' => fn ($query) => $query->where('ends_at', '>', $from)])
            ->orderBy('clinic_id')->get()->groupBy('doctor_id');

        $earliest = [];
        foreach ($doctors as $doctor) {
            $busy = $bookings->get($doctor->id, collect())->map(self::bookingRange(...))
                ->concat($leaves->get($doctor->id, collect())->map(fn ($leave) => [$leave->starts_at, $leave->ends_at]));
            $branches = $doctor->practices_exists ? $practices->get($doctor->id, collect()) : [null];
            $best = null;
            $clinicId = null;
            foreach ($branches as $practice) {
                $blocks = $practice ? $busy->concat($practice->closures->map(fn ($closure) => [$closure->starts_at, $closure->ends_at])) : $busy;
                $slot = self::firstOutsideBlocks(self::settings($doctor, $practice), $blocks, $from);
                if ($slot && ($best === null || $slot->lt($best))) {
                    $best = $slot;
                    $clinicId = $practice?->clinic_id;
                }
            }
            $earliest[$doctor->id] = $best ? [
                'date' => $best->toDateString(), 'time' => $best->format('H:i'), 'clinic_id' => $clinicId,
            ] : null;
        }

        return $earliest;
    }

    private static function firstOutsideBlocks(array $settings, Collection $blocks, Carbon $from): ?Carbon
    {
        if (! $settings['active']) {
            return null;
        }

        $blocks = $blocks->filter(fn ($range) => $range[0] < $range[1])
            ->sortBy(fn ($range) => $range[0]->getTimestamp())->values();
        $index = 0;
        $cursor = $from;
        while ($candidate = self::firstInterval($settings, $cursor)) {
            [$start, $finish] = $candidate;
            while (isset($blocks[$index]) && $blocks[$index][1]->lte($start)) {
                $index++;
            }
            if (! isset($blocks[$index]) || $blocks[$index][0]->gte($finish)) {
                return $start;
            }

            // Skip straight to the end of the conflict, even for long leaves.
            $cursor = $blocks[$index][1];
            $index++;
        }

        return null;
    }

    private static function firstInterval(array $settings, Carbon $from): ?array
    {
        $day = $from->copy()->startOfDay();
        // The week repeats. Include the same weekday next week if its slots have passed.
        for ($offset = 0; $offset <= 7; $offset++, $day->addDay()) {
            foreach (self::intervalsOn($day, $settings) as [$start, $finish]) {
                if ($start->gte($from)) {
                    return [$start, $finish];
                }
            }
        }

        return null;
    }
}
