<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function book(array $data): Appointment
    {
        $tz = config('app.timezone');
        $doctor = Doctor::findOrFail($data['doctor_id']);
        $start = Carbon::parse("{$data['date']} {$data['start_time']}", $tz);

        if ($start->lte(now($tz))) {
            $this->error('start_time', 'مينفعش تحجز في وقت عدّى.');
        }

        $hours = $doctor->workingHours()->where('weekday', $start->dayOfWeek)->first();
        if (! $hours) {
            $this->error('date', 'الدكتور مش موجود في اليوم ده.');
        }

        $open = Carbon::parse("{$data['date']} {$hours->start_time}", $tz);
        $close = Carbon::parse("{$data['date']} {$hours->end_time}", $tz);
        $end = $start->copy()->addMinutes($hours->slot_minutes);

        if ($start->lt($open) || $end->gt($close)) {
            $this->error('start_time', 'الوقت ده بره ساعات العمل.');
        }
        $diff = intdiv($start->timestamp - $open->timestamp, 60);
        if ($diff % $hours->slot_minutes !== 0) {
            $this->error('start_time', "الوقت لازم يتوافق مع مدة الجلسة ({$hours->slot_minutes} دقيقة).");
        }

        $phone = Patient::normalizePhone($data['patient_phone']);

        // القفل على صف الدكتور عشان حجزين في نفس اللحظة ميعدّوش مع بعض
        return DB::transaction(function () use ($doctor, $data, $start, $end, $phone) {
            Doctor::whereKey($doctor->id)->lockForUpdate()->first();

            $conflict = Appointment::where('doctor_id', $doctor->id)
                ->where('date', $data['date'])
                ->where('status', '!=', Appointment::CANCELLED)
                ->where('start_time', '<', $end->format('H:i:s'))
                ->where('end_time', '>', $start->format('H:i:s'))
                ->exists();

            if ($conflict) {
                $this->error('start_time', 'الموعد ده اتحجز قبل كده، اختار وقت تاني.');
            }

            $patient = Patient::updateOrCreate(['phone' => $phone], ['name' => $data['patient_name']]);

            return Appointment::create([
                'code' => $this->makeCode(),
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'patient_name' => $data['patient_name'],
                'patient_phone' => $phone,
                'date' => $data['date'],
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
                'status' => Appointment::PENDING,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function cancelBooking(Appointment $appointment): Appointment
    {
        $tz = config('app.timezone');

        if ($appointment->status === Appointment::CANCELLED) {
            $this->error('code', 'الحجز ده ملغي بالفعل.');
        }

        $start = Carbon::parse("{$appointment->date} {$appointment->start_time}", $tz);
        // الإلغاء قبل ساعتين بس، عشان الخانة تلحق تتاح لحد تاني
        if (now($tz)->addHours(2)->gt($start)) {
            $this->error('code', 'الإلغاء متاح لحد ساعتين قبل الموعد بس. كلّم العيادة.');
        }

        $appointment->update(['status' => Appointment::CANCELLED]);

        return $appointment;
    }

    public function daySlots(Doctor $doctor, string $date): array
    {
        $tz = config('app.timezone');
        $now = now($tz);
        $weekday = Carbon::parse($date, $tz)->dayOfWeek;

        $hours = $doctor->workingHours()->where('weekday', $weekday)->first();

        $booked = Appointment::where('doctor_id', $doctor->id)
            ->where('date', $date)
            ->where('status', '!=', Appointment::CANCELLED)
            ->orderBy('start_time')
            ->get();

        $slots = [];
        $used = [];

        if ($hours) {
            $time = Carbon::parse("$date {$hours->start_time}", $tz);
            $close = Carbon::parse("$date {$hours->end_time}", $tz);

            while ($time->copy()->addMinutes($hours->slot_minutes)->lte($close)) {
                $end = $time->copy()->addMinutes($hours->slot_minutes);
                $s = $time->format('H:i:s');
                $e = $end->format('H:i:s');

                $appt = $booked->first(fn ($a) => $a->start_time < $e && $a->end_time > $s);
                if ($appt) {
                    $used[$appt->id] = true;
                }

                $slots[] = [
                    'start' => $time->format('H:i'),
                    'end' => $end->format('H:i'),
                    'appointment' => $appt,
                    'is_past' => $time->lte($now),
                    'outside_hours' => false,
                ];
                $time = $end;
            }
        }

        foreach ($booked as $a) {
            if (isset($used[$a->id])) {
                continue;
            }
            $slots[] = [
                'start' => substr($a->start_time, 0, 5),
                'end' => substr($a->end_time, 0, 5),
                'appointment' => $a,
                'is_past' => Carbon::parse("$date {$a->start_time}", $tz)->lte($now),
                'outside_hours' => true,
            ];
        }

        usort($slots, fn ($x, $y) => strcmp($x['start'], $y['start']));

        return $slots;
    }

    public function freeSlots(Doctor $doctor, string $date): array
    {
        $free = [];
        foreach ($this->daySlots($doctor, $date) as $slot) {
            if ($slot['appointment'] === null && ! $slot['is_past']) {
                $free[] = ['start' => $slot['start'], 'end' => $slot['end']];
            }
        }

        return $free;
    }

    private function makeCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (Appointment::where('code', $code)->exists());

        return $code;
    }

    private function error(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}