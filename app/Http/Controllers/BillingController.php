<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BillingController extends Controller
{
    public function __construct(private StripeGateway $stripe, private PaymentService $payments)
    {
    }

    // The clinic sees its own balance, prices and history
    public function index(Request $request)
    {
        $clinic       = $request->user()->clinic;
        $transactions = $clinic->transactions()->latest('id')->paginate(15);

        return view('billing.index', ['clinic' => $clinic, 'transactions' => $transactions, 'online' => $this->stripe->enabled()]);
    }

    // Choose a plan or add credit
    public function upgrade(Request $request)
    {
        return view('billing.upgrade', [
            'clinic'   => $request->user()->clinic,
            'plans'    => config('saas.plans'),
            'currency' => strtoupper(config('saas.currency')),
            'online'   => $this->stripe->enabled(),
        ]);
    }

    // Create a pending payment and send the clinic to Stripe's hosted payment page
    public function checkout(Request $request)
    {
        $clinic = $request->user()->clinic;

        if (! $this->stripe->enabled()) {
            return back()->with('warning', 'Online payment is not set up yet. Please contact support.');
        }
        if ($clinic->isSuspended()) {
            return back()->with('warning', 'This account is suspended. Please contact support.');
        }

        $data = $request->validate([
            'kind'   => ['required', 'in:plan,topup'],
            'plan'   => ['required_if:kind,plan', 'nullable', 'in:' . implode(',', array_keys(config('saas.plans')))],
            'amount' => ['required_if:kind,topup', 'nullable', 'numeric', 'min:' . config('saas.topup_min'), 'max:' . config('saas.topup_max')],
        ]);

        if ($data['kind'] === 'topup' && $clinic->isTrial()) {
            return back()->with('warning', 'Please choose a paid plan first.');
        }

        if ($data['kind'] === 'plan') {
            $plan  = config('saas.plans.' . $data['plan']);
            $price = (float) $plan['price'];
            $row   = ['kind' => 'plan', 'plan_key' => $data['plan'], 'amount' => $price, 'credit' => $plan['credit'], 'days' => $plan['days']];
            $title = $plan['name'] . ' plan (' . $plan['days'] . ' days)';
        } else {
            $price = round((float) $data['amount'], 2);
            $row   = ['kind' => 'topup', 'plan_key' => null, 'amount' => $price, 'credit' => $price, 'days' => 0];
            $title = 'Credit top-up';
        }

        $payment = Payment::create($row + [
            'clinic_id' => $clinic->id,
            'provider'  => 'stripe',
            'currency'  => config('saas.currency'),
            'status'    => Payment::PENDING,
        ]);

        try {
            $session = $this->stripe->createCheckout(
                $payment,
                $title,
                route('billing.success') . '?session_id={CHECKOUT_SESSION_ID}',
                route('billing.cancel'),
                $request->user()->email,
            );
        } catch (Throwable $e) {
            Log::warning('Stripe checkout failed: ' . $e->getMessage());
            $payment->update(['status' => Payment::FAILED]);

            return back()->with('warning', 'Could not start the payment. Please try again or contact support.');
        }

        $payment->update(['provider_ref' => $session['id']]);

        return redirect()->away($session['url']);
    }

    // Stripe sends the clinic back here after paying. We ask Stripe if it was really paid (never trust the URL alone).
    public function success(Request $request)
    {
        $payment = Payment::where('clinic_id', $request->user()->clinic_id)
            ->where('provider_ref', (string) $request->query('session_id'))
            ->first();

        if (! $payment) {
            return redirect()->route('billing')->with('warning', 'Payment not found.');
        }

        if (! $payment->isPaid() && $this->stripe->isPaid($payment->provider_ref)) {
            $this->payments->fulfil($payment);
        }

        return redirect()->route('billing')->with(
            $payment->fresh()->isPaid() ? 'success' : 'warning',
            $payment->fresh()->isPaid()
                ? 'Payment received. Thank you! Your plan and credit are updated.'
                : 'We have not received the payment confirmation yet. Please refresh this page in a minute.'
        );
    }

    public function cancel()
    {
        return redirect()->route('billing')->with('warning', 'Payment cancelled. Nothing was charged.');
    }

    // Stripe tells us about a payment itself (covers the case where the clinic closes the browser after paying)
    public function webhook(Request $request)
    {
        if (! $this->stripe->validSignature($request->getContent(), $request->header('Stripe-Signature'))) {
            return response('invalid signature', 400);
        }

        $event  = $request->json('type');
        $object = $request->json('data.object', []);

        if (in_array($event, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
            && ($object['payment_status'] ?? null) === 'paid') {
            $payment = Payment::where('provider_ref', $object['id'] ?? '')->first();

            if ($payment) {
                $this->payments->fulfil($payment);
            }
        }

        return response('ok');
    }
}
