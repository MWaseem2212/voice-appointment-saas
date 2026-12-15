<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** Admin only: manage every clinic (status, WhatsApp, subscription, credit, password). */
class ClinicController extends Controller
{
    public function index()
    {
        $clinics        = Clinic::with('users')->orderBy('name')->get();
        $removedClinics = Clinic::onlyTrashed()->orderBy('name')->get();

        return view('clinics.index', compact('clinics', 'removedClinics'));
    }

    public function show(Clinic $clinic)
    {
        $transactions = $clinic->transactions()->latest('id')->paginate(15);
        $owner        = $clinic->users()->orderBy('id')->first();
        $recent       = Appointment::where('clinic_id', $clinic->id)->latest('id')->limit(5)->get();
        $appointmentCount = Appointment::where('clinic_id', $clinic->id)->count();

        return view('clinics.show', compact('clinic', 'transactions', 'owner', 'recent', 'appointmentCount'));
    }

    public function edit(Clinic $clinic)
    {
        return view('clinics.edit', compact('clinic'));
    }

    // Profile + prices
    public function update(Request $request, Clinic $clinic)
    {
        $data = $request->validate(Clinic::profileRules() + [
            'plan_name'             => ['nullable', 'string', 'max:50'],
            'rate_per_message'      => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'voice_rate'            => ['required', 'numeric', 'min:0', 'max:100000'],
            'low_balance_threshold' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $clinic->update($data);

        return redirect()->route('clinics.show', $clinic)->with('success', 'Clinic updated.');
    }

    // Whole account: trial / active / suspended
    public function status(Request $request, Clinic $clinic)
    {
        $data = $request->validate([
            'status'           => ['required', 'in:' . implode(',', [Clinic::TRIAL, Clinic::ACTIVE, Clinic::SUSPENDED])],
            'suspended_reason' => ['nullable', 'string', 'max:255'],
        ]);

        // trial -> active (paid): WhatsApp becomes available and is switched on (unless blocked)
        if ($clinic->status === Clinic::TRIAL && $data['status'] === Clinic::ACTIVE && ! $clinic->whatsapp_blocked) {
            $clinic->whatsapp_enabled = true;
        }

        $clinic->update([
            'status'           => $data['status'],
            'suspended_reason' => $data['status'] === Clinic::SUSPENDED ? ($data['suspended_reason'] ?? null) : null,
        ]);

        return redirect()->route('clinics.show', $clinic)->with('success', 'Account status is now: ' . $clinic->statusLabel() . '.');
    }

    // Block / unblock WhatsApp for this clinic (for example when the WhatsApp bill is not paid). The rest of the app keeps working.
    public function whatsapp(Clinic $clinic)
    {
        $clinic->update(['whatsapp_blocked' => ! $clinic->whatsapp_blocked]);

        return redirect()->route('clinics.show', $clinic)->with(
            'success',
            'WhatsApp is now ' . ($clinic->whatsapp_blocked ? 'BLOCKED' : 'allowed') . ' for ' . $clinic->name . '.'
        );
    }

    // Subscription: push valid_until forward by N months (from today, or from the current end date if it is later)
    public function extend(Request $request, Clinic $clinic)
    {
        $data = $request->validate(['months' => ['required', 'integer', 'in:1,3,6,12']]);

        $from = ($clinic->valid_until && $clinic->valid_until->isFuture()) ? $clinic->valid_until->copy() : now();

        $clinic->update(['valid_until' => $from->addMonthsNoOverflow((int) $data['months'])->toDateString()]);

        return redirect()->route('clinics.show', $clinic)->with('success', 'Subscription now valid until ' . $clinic->valid_until->format('d M Y') . '.');
    }

    // Clinic paid an advance: add credit
    public function topup(Request $request, Clinic $clinic)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'note'   => ['nullable', 'string', 'max:200'],
        ]);

        $clinic->addCredit((float) $data['amount'], $data['note'] ?: 'Advance payment');

        return redirect()->route('clinics.show', $clinic)->with(
            'success',
            'Rs ' . number_format((float) $data['amount'], 2) . ' added. New balance: Rs ' . number_format((float) $clinic->credit_balance, 2)
        );
    }

    // Manual charge, e.g. a monthly fee. The balance may go below zero (the clinic owes), and then the service stops.
    public function charge(Request $request, Clinic $clinic)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'note'   => ['required', 'string', 'max:200'],
        ]);

        $clinic->adminCharge((float) $data['amount'], $data['note']);

        return redirect()->route('clinics.show', $clinic)->with(
            'success',
            'Rs ' . number_format((float) $data['amount'], 2) . ' charged. New balance: Rs ' . number_format((float) $clinic->credit_balance, 2)
        );
    }

    // Admin sets a new password for the clinic owner (there is no email reset in this demo)
    public function password(Request $request, Clinic $clinic)
    {
        $data = $request->validate(['password' => ['required', Password::min(8)]]);

        $owner = $clinic->users()->orderBy('id')->first();

        if (! $owner) {
            return back()->with('warning', 'This clinic has no user.');
        }

        $owner->update(['password' => $data['password']]);

        return redirect()->route('clinics.show', $clinic)->with('success', 'New password set for ' . $owner->email . '.');
    }

    // Remove a clinic (soft delete): it cannot log in or send, but the history is kept and it can be restored
    public function destroy(Clinic $clinic)
    {
        $clinic->delete();

        return redirect()->route('clinics.index')->with('success', $clinic->name . ' was removed. You can restore it from the list below.');
    }

    public function restore(int $id)
    {
        $clinic = Clinic::onlyTrashed()->findOrFail($id);
        $clinic->restore();

        return redirect()->route('clinics.show', $clinic)->with('success', $clinic->name . ' restored.');
    }
}
