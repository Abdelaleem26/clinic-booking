<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function doctors()
    {
        return Doctor::orderBy('name')->get(['id', 'name', 'specialty']);
    }

    public function slots(Request $request, BookingService $booking)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
        ]);

        $doctor = isset($data['doctor_id']) ? Doctor::findOrFail($data['doctor_id']) : Doctor::orderBy('id')->firstOrFail();

        return [
            'doctor' => $doctor->only('id', 'name', 'specialty'),
            'date' => $data['date'],
            'slots' => $booking->freeSlots($doctor, $data['date']),
        ];
    }

    public function store(Request $request, BookingService $booking)
    {
        if ($request->has('patient_phone')) {
            $request->merge(['patient_phone' => Patient::normalizePhone($request->input('patient_phone'))]);
        }

        $data = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'patient_name' => ['required', 'string', 'min:2', 'max:100'],
            'patient_phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'patient_name.required' => 'الاسم مطلوب.',
            'patient_phone.required' => 'رقم التليفون مطلوب.',
            'patient_phone.regex' => 'رقم التليفون لازم يكون موبايل مصري صحيح (مثال: 01012345678).',
            'start_time.date_format' => 'صيغة الوقت لازم تكون HH:MM.',
        ]);

        $appointment = $booking->book($data);

        return response()->json($appointment->load('doctor:id,name,specialty'), 201);
    }

    public function show(Request $request, string $code)
    {
        return $this->find($request, $code)->load('doctor:id,name,specialty');
    }

    public function cancel(Request $request, string $code, BookingService $booking)
    {
        $appointment = $booking->cancelBooking($this->find($request, $code));

        return $appointment->load('doctor:id,name,specialty');
    }

    private function find(Request $request, string $code): Appointment
    {
        $request->validate(['phone' => ['required', 'string']]);

        return Appointment::where('code', strtoupper($code))
            ->where('patient_phone', Patient::normalizePhone($request->input('phone')))
            ->firstOr(fn () => abort(404, 'مفيش حجز بالبيانات دي.'));
    }
}
