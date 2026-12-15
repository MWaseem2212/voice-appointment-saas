<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Services\WhatsAppService;
use App\Support\AppointmentMessage;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function __construct(private WhatsAppService $whatsapp)
    {
    }

    private function clinic(): Clinic
    {
        return auth()->user()->clinic;
    }

    // A clinic can only touch its own appointments
    private function owned(Appointment $appointment): Appointment
    {
        abort_unless($appointment->clinic_id === $this->clinic()->id, 404);

        return $appointment;
    }

    // READ (list + search)
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $appointments = Appointment::where('clinic_id', $this->clinic()->id)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('customer_name', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%")
                      ->orWhere('details', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')
            ->paginate(9)
            ->withQueryString();

        return view('appointments.index', ['appointments' => $appointments, 'q' => $q, 'clinic' => $this->clinic()]);
    }

    public function create()
    {
        // trial or subscription finished: no new appointments until the clinic pays
        if ($problem = $this->clinic()->accountProblem()) {
            return redirect()->route('dashboard')->with('warning', $problem);
        }

        return view('appointments.create', ['clinic' => $this->clinic()]);
    }

    // CREATE: only saves. Sending on WhatsApp is a separate, deliberate step (so nothing is charged by mistake).
    public function store(Request $request)
    {
        if ($problem = $this->clinic()->accountProblem()) {
            return redirect()->route('dashboard')->with('warning', $problem);
        }

        $data = $this->validated($request);
        $data['public_token'] = Str::random(32);
        $data['clinic_id']    = $this->clinic()->id;

        $appointment = Appointment::create($data);

        // a clinic without WhatsApp: the appointment is simply saved in its dashboard, nothing else to do
        return redirect()->route('appointments.show', $appointment)->with(
            'success',
            $this->clinic()->usesWhatsApp()
                ? 'Appointment created. Now choose whether to send it on WhatsApp.'
                : 'Appointment saved.'
        );
    }

    // Appointment + the exact WhatsApp message + the Send button
    public function show(Appointment $appointment)
    {
        $this->owned($appointment);
        $appointment->load('clinic');

        return view('appointments.show', [
            'appointment' => $appointment,
            'clinic'      => $appointment->clinic,
            'message'     => $appointment->clinic->usesWhatsApp() ? AppointmentMessage::for($appointment)->text() : null,
        ]);
    }

    public function edit(Appointment $appointment)
    {
        $this->owned($appointment);

        return view('appointments.edit', compact('appointment'));
    }

    // UPDATE
    public function update(Request $request, Appointment $appointment)
    {
        $this->owned($appointment);
        $appointment->update($this->validated($request, $appointment));

        return redirect()->route('appointments.show', $appointment)->with('success', 'Appointment updated.');
    }

    // DELETE
    public function destroy(Appointment $appointment)
    {
        $this->owned($appointment)->delete();

        return redirect()->route('appointments.index')->with('success', 'Appointment deleted.');
    }

    // Send (or send again) the WhatsApp message. Each sent message is charged to the clinic credit.
    public function send(Appointment $appointment)
    {
        $this->owned($appointment);

        // not using WhatsApp (trial, not chosen, or blocked): nothing to send, and nothing is marked as failed
        if (! $this->clinic()->usesWhatsApp()) {
            return redirect()->route('appointments.show', $appointment)->with('warning', $this->clinic()->whatsappNote());
        }

        $result = $this->whatsapp->sendAppointment($appointment);

        return redirect()->route('appointments.show', $appointment)->with(
            $result['ok'] ? 'success' : 'warning',
            $result['ok'] ? 'WhatsApp message sent.' : 'WhatsApp message was NOT sent: ' . $result['error']
        );
    }

    // Public page opened from the WhatsApp link (no login needed)
    public function publicShow(string $token)
    {
        $appointment = Appointment::with('clinic')->where('public_token', $token)->firstOrFail();

        return view('appointments.public', [
            'appointment' => $appointment,
            'clinic'      => $appointment->clinic,
            'arriveBy'    => AppointmentMessage::for($appointment)->arriveBy(),
        ]);
    }

    private function validated(Request $request, ?Appointment $current = null): array
    {
        // the doctor must be one of the clinic's doctors (the one already saved on this appointment stays allowed)
        $doctors = $this->clinic()->doctorList();
        if ($current && filled($current->doctor_name)) {
            $doctors[] = $current->doctor_name;
        }

        $request->merge(['phone' => PhoneNumber::normalize((string) $request->input('phone'))]);

        return $request->validate([
            'customer_name'    => ['required', 'string', 'max:255'],
            'phone'            => ['required', 'regex:/^\d{10,15}$/'],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'doctor_name'      => ['nullable', 'string', 'max:255', ...(count($doctors) ? [Rule::in($doctors)] : [])],
            'details'          => ['nullable', 'string', 'max:5000'],
        ], [
            'phone.regex' => 'Enter a valid WhatsApp number with country code, e.g. +92 300 1234567 or 0300 1234567.',
        ]);
    }
}
