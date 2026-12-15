<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * A payment really succeeded: give the plan/credit. Safe to call many times
     * (browser redirect AND webhook both call it): the clinic is only credited once.
     */
    public function fulfil(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $locked = Payment::lockForUpdate()->find($payment->id);

            if (! $locked || $locked->isPaid()) {
                return false;
            }

            $clinic = Clinic::withTrashed()->lockForUpdate()->find($locked->clinic_id);

            $locked->forceFill(['status' => Payment::PAID, 'paid_at' => now()])->save();

            if ($locked->kind === 'plan') {
                $plan = config('saas.plans.' . $locked->plan_key);
                $clinic->activatePlan($plan['name'] ?? ucfirst((string) $locked->plan_key), (int) $locked->days);
            }

            if ((float) $locked->credit > 0) {
                $clinic->addCredit((float) $locked->credit, 'Online payment: ' . ($locked->kind === 'plan' ? ucfirst((string) $locked->plan_key) . ' plan' : 'credit top-up') . ' (#' . $locked->id . ')');
            }

            return true;
        });
    }
}
