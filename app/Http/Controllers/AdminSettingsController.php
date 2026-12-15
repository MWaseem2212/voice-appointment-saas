<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

/** Admin only: the numbers that apply to every NEW signup (trial length, free credit, default prices). */
class AdminSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'trialDays'   => Setting::trialDays(),
            'trialCredit' => Setting::trialCredit(),
            'messageRate' => Setting::defaultMessageRate(),
            'voiceRate'   => Setting::defaultVoiceRate(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'trial_days'           => ['required', 'integer', 'min:0', 'max:365'],
            'trial_credit'         => ['required', 'numeric', 'min:0', 'max:100000'],
            'default_message_rate' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'default_voice_rate'   => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return redirect()->route('admin.settings')->with('success', 'Saved. New signups get ' . $data['trial_days'] . ' days of free trial.');
    }
}
