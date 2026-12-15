<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $clinic = $request->user()->clinic;
        $base   = Appointment::where('clinic_id', $clinic->id);

        $stats = [
            'today'    => (clone $base)->whereDate('appointment_date', today())->count(),
            'upcoming' => (clone $base)->whereDate('appointment_date', '>', today())->count(),
            'total'    => (clone $base)->count(),
            'sent'     => (clone $base)->where('whatsapp_status', 'sent')->count(),
            'not_sent' => (clone $base)->where('whatsapp_status', '!=', 'sent')->count(),
        ];

        $todays = (clone $base)->whereDate('appointment_date', today())->orderBy('appointment_time')->get();
        $recent = (clone $base)->latest('id')->limit(6)->get();

        $wa = $clinic->usesWhatsApp();

        return view('dashboard', compact('clinic', 'stats', 'todays', 'recent', 'wa'));
    }
}
