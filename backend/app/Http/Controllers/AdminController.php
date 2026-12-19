<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\WorkingHour;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function appointments(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(Appointment::STATUSES)],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = Appointment::with('doctor:id,name');
        if ($request->filled('date')) {
            $query->where('date', $request->date);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        return $query->orderBy('date')->orderBy('start_time')->paginate(30);
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Appointment::STATUSES)],
        ]);

        if ($appointment->status === Appointment::CANCELLED && $data['status'] !== Appointment::CANCELLED) {
            throw ValidationException::withMessages(['status' => ['الحجز ملغي، اعمل حجز جديد.']]);
        }

        $appointment->update($data);

        return $appointment->load('doctor:id,name');
    }

    public function today(Request $request, BookingService $booking)
    {
        $date = now(config('app.timezone'))->format('Y-m-d');

        $doctors = $request->filled('doctor_id')
            ? Doctor::whereKey($request->doctor_id)->get()
            : Doctor::orderBy('name')->get();

        return [
            'date' => $date,
            'doctors' => $doctors->map(fn ($d) => [
                'doctor' => $d->only('id', 'name', 'specialty'),
                'slots' => $booking->daySlots($d, $date),
            ])->values(),
        ];
    }

    public function workingHours(Request $request)
    {
        $query = WorkingHour::query();
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        return $query->orderBy('doctor_id')->orderBy('weekday')->get();
    }

    public function saveWorkingHours(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'weekday' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_minutes' => ['required', 'integer', 'between:5,240'],
        ], [
            'end_time.after' => 'وقت النهاية لازم يكون بعد البداية.',
        ]);

        $minutes = (strtotime($data['end_time']) - strtotime($data['start_time'])) / 60;
        if ($minutes < $data['slot_minutes']) {
            return response()->json([
                'message' => 'مدة الجلسة أطول من ساعات العمل.',
                'errors' => ['slot_minutes' => ['مدة الجلسة أطول من ساعات العمل.']],
            ], 422);
        }

        $hours = WorkingHour::updateOrCreate(
            ['doctor_id' => $data['doctor_id'], 'weekday' => $data['weekday']],
            [
                'start_time' => $data['start_time'] . ':00',
                'end_time' => $data['end_time'] . ':00',
                'slot_minutes' => $data['slot_minutes'],
            ]
        );

        return response()->json(
            array_merge($hours->toArray(), [
                'affected_appointments' => $this->countAffected($hours->doctor_id, (int) $hours->weekday, $data['start_time'], $data['end_time']),
            ]),
            $hours->wasRecentlyCreated ? 201 : 200
        );
    }

    public function deleteWorkingHour(WorkingHour $workingHour)
    {
        $affected = $this->countAffected($workingHour->doctor_id, (int) $workingHour->weekday);
        $workingHour->delete();

        return response()->json(['affected_appointments' => $affected]);
    }

    private function countAffected(int $doctorId, int $weekday, ?string $start = null, ?string $end = null): int
    {
        $today = now(config('app.timezone'))->format('Y-m-d');

        return Appointment::where('doctor_id', $doctorId)
            ->where('status', '!=', Appointment::CANCELLED)
            ->where('date', '>=', $today)
            ->get()
            ->filter(function ($a) use ($weekday, $start, $end) {
                if (Carbon::parse($a->date)->dayOfWeek !== $weekday) {
                    return false;
                }

                return $start === null || $a->start_time < $start . ':00' || $a->end_time > $end . ':00';
            })
            ->count();
    }
}
