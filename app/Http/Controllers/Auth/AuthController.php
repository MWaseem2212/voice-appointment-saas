<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // emails are stored in lowercase, so "Ali@Gmail.com" and "ali@gmail.com" are the same login
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email or password is wrong.']);
        }

        $request->session()->regenerate();

        return redirect()->intended($this->homeFor($request->user()));
    }

    public function showRegister()
    {
        return view('auth.register', ['trialDays' => Setting::trialDays()]);
    }

    // Open signup: anybody can create a clinic account. It starts a free trial (days and credit are set by the admin).
    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate(array_merge(Clinic::profileRules(), [
            'owner_name' => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password'   => ['required', 'confirmed', Password::min(8)],
        ]));

        // One person, one trial: the same Gmail inbox written another way (dots, +tag) is refused too
        $canonical = User::canonicalEmail($data['email']);

        if (User::where('email_canonical', $canonical)->exists()) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'This email is already registered. Please login.']);
        }

        $wantsWhatsApp = $request->boolean('wants_whatsapp');

        $user = DB::transaction(function () use ($data, $canonical, $wantsWhatsApp) {
            $clinic = Clinic::create([
                'name'                  => $data['name'],
                'phone'                 => $data['phone'] ?? null,
                'address'               => $data['address'],
                'doctors'               => $data['doctors'] ?? null,
                'arrive_before_minutes' => $data['arrive_before_minutes'],
                'instructions'          => $data['instructions'] ?? null,
                'maps_link'             => $data['maps_link'] ?? null,
                'status'                => Clinic::TRIAL,
                'plan_name'             => 'Trial',
                'valid_until'           => now()->addDays(Setting::trialDays())->toDateString(),
                // the choice of the clinic. It only starts working after the trial, on a paid plan.
                'whatsapp_enabled'      => $wantsWhatsApp,
                'credit_balance'        => 0,
                'rate_per_message'      => Setting::defaultMessageRate(),
                'voice_rate'            => Setting::defaultVoiceRate(),
            ]);

            $trialCredit = Setting::trialCredit();
            if ($trialCredit > 0) {
                $clinic->addCredit($trialCredit, 'Free trial credit');
            }

            $user = new User(['name' => $data['owner_name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->forceFill(['role' => User::CLINIC, 'clinic_id' => $clinic->id, 'email_canonical' => $canonical])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Welcome! Your free trial has started (' . Setting::trialDays() . ' days). Press "New appointment (voice)" to create your first appointment.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function suspended(Request $request)
    {
        $clinic = $request->user()->clinic;

        // nothing wrong with this account: go to the normal page
        if (! $clinic || ! ($clinic->trashed() || $clinic->isSuspended())) {
            return redirect($this->homeFor($request->user()));
        }

        return view('auth.suspended', compact('clinic'));
    }

    private function homeFor(User $user): string
    {
        return $user->isAdmin() ? route('admin.dashboard') : route('dashboard');
    }
}
