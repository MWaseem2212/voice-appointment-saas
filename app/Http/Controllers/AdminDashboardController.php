<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\CreditTransaction;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $monthStart = now()->startOfMonth();

        $clinics = Clinic::all();

        $counts = [
            'total'     => $clinics->count(),
            'trial'     => $clinics->filter(fn (Clinic $c) => $c->status === Clinic::TRIAL && ! $c->isExpired())->count(),
            'active'    => $clinics->filter(fn (Clinic $c) => $c->status === Clinic::ACTIVE && ! $c->isExpired())->count(),
            'suspended' => $clinics->filter(fn (Clinic $c) => $c->isSuspended())->count(),
            'expired'   => $clinics->filter(fn (Clinic $c) => ! $c->isSuspended() && $c->isExpired())->count(),
        ];

        $thisMonth = CreditTransaction::where('created_at', '>=', $monthStart);

        $stats = [
            'credit_held'      => (float) $clinics->sum('credit_balance'),
            'messages'         => (clone $thisMonth)->where('type', CreditTransaction::MESSAGE)->count(),
            'voice'            => (clone $thisMonth)->where('type', CreditTransaction::VOICE)->count(),
            // money taken from clinics this month (messages + voice + manual charges, minus refunds)
            'charged'          => -1 * (float) (clone $thisMonth)->whereIn('type', [
                CreditTransaction::MESSAGE, CreditTransaction::VOICE, CreditTransaction::CHARGE, CreditTransaction::REFUND,
            ])->sum('amount'),
            'topups'           => (float) (clone $thisMonth)->where('type', CreditTransaction::TOPUP)->sum('amount'),
            'appointments'     => Appointment::where('created_at', '>=', $monthStart)->count(),
        ];

        $needAttention = $clinics
            ->filter(fn (Clinic $c) => ! $c->isSuspended() && ($c->isExpired() || (! $c->isTrial() && $c->isLowOnCredit())))
            ->sortBy('credit_balance')
            ->take(8);

        $latest = Clinic::with('users')->latest('id')->limit(5)->get();

        return view('admin.dashboard', compact('counts', 'stats', 'needAttention', 'latest'));
    }
}
