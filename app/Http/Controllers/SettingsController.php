<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        return view('settings.edit', ['clinic' => $request->user()->clinic]);
    }

    // The clinic profile: address, doctor, arrive-before minutes, instructions. It goes into every WhatsApp message.
    public function update(Request $request)
    {
        $request->user()->clinic->update($request->validate(Clinic::profileRules()));

        return redirect()->route('settings.edit')->with('success', 'Clinic information saved. New messages will use it.');
    }

    // The clinic chooses whether it wants WhatsApp messages (only possible on a paid plan)
    public function whatsapp(Request $request)
    {
        $clinic = $request->user()->clinic;

        if (! $clinic->whatsappAvailable()) {
            return back()->with('warning', $clinic->whatsappNote());
        }

        $clinic->update(['whatsapp_enabled' => $request->boolean('whatsapp_enabled')]);

        $back = $request->boolean('back') ? back() : redirect()->route('settings.edit');

        return $back->with('success', $clinic->whatsapp_enabled
            ? 'WhatsApp messages are ON. You can now send appointments to patients on WhatsApp.'
            : 'WhatsApp messages are OFF. Appointments are only saved in your dashboard.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Current password is wrong.']);
        }

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('settings.edit')->with('success', 'Password changed.');
    }
}
