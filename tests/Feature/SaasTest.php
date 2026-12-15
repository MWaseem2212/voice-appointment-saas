<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Setting;
use App\Models\User;
use App\Support\AppointmentMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SaasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'whatsapp.token'           => 'test-token',
            'whatsapp.phone_number_id' => '123',
            'whatsapp.mode'            => 'text',
            'whatsapp.notify_number'   => null,
            'groq.api_key'             => 'test-groq',
        ]);
    }

    private function clinic(array $o = []): Clinic
    {
        $clinic = Clinic::create($o + [
            'name'                  => 'Smile Dental',
            'doctors'               => 'Dr. Ali',
            'address'               => 'Main Road, Lahore',
            'arrive_before_minutes' => 15,
            'instructions'          => 'Bring previous reports.',
            'whatsapp_enabled'      => true,
            'rate_per_message'      => 10,
            'voice_rate'            => 2,
            'status'                => Clinic::ACTIVE,
        ]);

        if (($o['credit'] ?? 500) > 0) {
            $clinic->addCredit($o['credit'] ?? 500, 'advance');
        }

        return $clinic;
    }

    private function userFor(Clinic $clinic): User
    {
        static $n = 0;
        $n++;

        $user = new User(['name' => 'Owner ' . $n, 'email' => "owner{$n}@example.com", 'password' => 'secret123']);
        $user->forceFill(['role' => User::CLINIC, 'clinic_id' => $clinic->id, 'email_canonical' => User::canonicalEmail($user->email)])->save();

        return $user;
    }

    private function admin(): User
    {
        $user = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret123']);
        $user->forceFill(['role' => User::ADMIN, 'email_canonical' => User::canonicalEmail($user->email)])->save();

        return $user;
    }

    private function appointment(Clinic $clinic, array $o = []): Appointment
    {
        return Appointment::create($o + [
            'clinic_id'        => $clinic->id,
            'customer_name'    => 'Ahmed',
            'phone'            => '923001234567',
            'appointment_date' => '2026-12-20',
            'appointment_time' => '10:00',
            'details'          => 'Dental checkup',
            'public_token'     => str()->random(32),
        ]);
    }

    /* ---------------- signup / login / roles ---------------- */

    public function test_clinic_can_sign_up_and_gets_a_trial(): void
    {
        $this->post('/register', [
            'name' => 'New Clinic', 'doctors' => 'Dr. Sara', 'address' => 'Mall Road', 'arrive_before_minutes' => 20,
            'instructions' => 'Come fasting.', 'owner_name' => 'Sara', 'email' => 'sara@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $clinic = Clinic::firstOrFail();
        $this->assertSame('trial', $clinic->status);
        $this->assertFalse($clinic->whatsapp_enabled);
        $this->assertEquals(config('saas.trial_credit'), (float) $clinic->credit_balance);
        $this->assertSame($clinic->id, User::where('email', 'sara@example.com')->firstOrFail()->clinic_id);
        $this->assertAuthenticated();
    }

    public function test_trial_length_comes_from_the_admin_setting(): void
    {
        Setting::put('trial_days', 7);
        Setting::put('trial_credit', 20);

        $this->post('/register', [
            'name' => 'Seven Day Clinic', 'doctors' => 'Dr. Z', 'address' => 'Somewhere', 'arrive_before_minutes' => 10,
            'owner_name' => 'Zed', 'email' => 'zed@example.com', 'wants_whatsapp' => 1,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $clinic = Clinic::firstOrFail();
        $this->assertSame(now()->addDays(7)->toDateString(), $clinic->valid_until->toDateString());
        $this->assertEquals(20.00, (float) $clinic->credit_balance);
        $this->assertTrue($clinic->whatsapp_enabled);      // the clinic's choice is saved...
        $this->assertFalse($clinic->usesWhatsApp());        // ...but it does nothing during the trial
    }

    public function test_the_same_email_cannot_sign_up_twice_not_even_written_differently(): void
    {
        $base = [
            'name' => 'Clinic', 'doctors' => 'Dr. A', 'address' => 'Somewhere', 'arrive_before_minutes' => 10,
            'owner_name' => 'Owner', 'password' => 'password123', 'password_confirmation' => 'password123',
        ];

        $this->post('/register', $base + ['email' => 'Ali.Khan@gmail.com'])->assertRedirect('/dashboard');
        $this->post('/logout');

        foreach (['ali.khan@gmail.com', 'alikhan@gmail.com', 'ali.khan+trial2@gmail.com', 'alikhan@googlemail.com'] as $again) {
            $this->post('/register', $base + ['email' => $again])->assertSessionHasErrors('email');
        }

        $this->assertSame(1, User::count());
        $this->assertSame(1, Clinic::count());
    }

    public function test_login_ignores_email_capital_letters(): void
    {
        $user = $this->userFor($this->clinic());

        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'secret123'])->assertRedirect('/dashboard');
    }

    public function test_expired_trial_cannot_create_new_appointments(): void
    {
        $clinic = $this->clinic(['status' => Clinic::TRIAL, 'valid_until' => now()->subDay()->toDateString()]);

        $this->actingAs($this->userFor($clinic))->get('/appointments/create')->assertRedirect('/dashboard');
        $this->assertSame(0, Appointment::count());
    }

    public function test_admin_can_change_trial_settings(): void
    {
        $this->actingAs($this->admin())->put('/admin/settings', [
            'trial_days' => 10, 'trial_credit' => 30, 'default_message_rate' => 12, 'default_voice_rate' => 3,
        ])->assertRedirect('/admin/settings');

        $this->assertSame(10, Setting::trialDays());
        $this->assertEquals(30.0, Setting::trialCredit());
        $this->actingAs($this->userFor($this->clinic()))->get('/admin/settings')->assertForbidden();
    }

    public function test_role_cannot_be_set_from_the_signup_form(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky', 'doctors' => 'Dr. X', 'address' => 'Somewhere', 'arrive_before_minutes' => 10,
            'owner_name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'admin',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);

        $this->assertSame('clinic', User::where('email', 'sneaky@example.com')->firstOrFail()->role);
    }

    public function test_login_goes_to_the_right_dashboard(): void
    {
        $user = $this->userFor($this->clinic());
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->post('/logout');

        $admin = $this->admin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret123'])->assertRedirect('/admin');
    }

    public function test_clinic_cannot_open_admin_pages_and_guest_is_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');

        $this->actingAs($this->userFor($this->clinic()))->get('/admin')->assertForbidden();
        $this->actingAs($this->userFor($this->clinic()))->get('/admin/clinics')->assertForbidden();
    }

    public function test_admin_sees_the_clinic_list(): void
    {
        $this->clinic();

        $this->actingAs($this->admin())->get('/admin')->assertOk();
        $this->actingAs($this->admin())->get('/admin/clinics')->assertOk()->assertSee('Smile Dental');
    }

    public function test_suspended_clinic_is_stopped(): void
    {
        $clinic = $this->clinic(['status' => Clinic::SUSPENDED, 'suspended_reason' => 'Fee not paid']);

        $this->actingAs($this->userFor($clinic))->get('/dashboard')->assertRedirect('/suspended');
    }

    /* ---------------- tenant isolation ---------------- */

    public function test_a_clinic_cannot_see_another_clinics_appointments(): void
    {
        $mine  = $this->clinic();
        $other = $this->clinic(['name' => 'Other Clinic']);
        $theirs = $this->appointment($other, ['customer_name' => 'Secret Patient']);

        $me = $this->userFor($mine);

        $this->actingAs($me)->get("/appointments/{$theirs->id}")->assertNotFound();
        $this->actingAs($me)->post("/appointments/{$theirs->id}/send")->assertNotFound();
        $this->actingAs($me)->get('/appointments')->assertOk()->assertDontSee('Secret Patient');
    }

    /* ---------------- create, then send (two separate steps) ---------------- */

    public function test_creating_an_appointment_does_not_send_or_charge(): void
    {
        Http::fake();

        $clinic = $this->clinic();

        $this->actingAs($this->userFor($clinic))->post('/appointments', [
            'customer_name' => 'Ahmed', 'phone' => '0300 1234567',
            'appointment_date' => '2026-12-20', 'appointment_time' => '10:00', 'details' => 'Checkup',
        ])->assertRedirect();

        $a = Appointment::firstOrFail();
        $this->assertSame($clinic->id, $a->clinic_id);
        $this->assertSame('923001234567', $a->phone);
        $this->assertSame('pending', $a->whatsapp_status);
        $this->assertEquals(500.00, (float) $clinic->fresh()->credit_balance);
        Http::assertNothingSent();
    }

    public function test_sending_charges_the_clinic_credit(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]], 200)]);

        $clinic = $this->clinic();
        $a      = $this->appointment($clinic);

        $this->actingAs($this->userFor($clinic))->post("/appointments/{$a->id}/send")->assertRedirect();

        $this->assertSame('sent', $a->fresh()->whatsapp_status);
        $this->assertEquals(490.00, (float) $clinic->fresh()->credit_balance);
        $this->assertDatabaseHas('credit_transactions', ['clinic_id' => $clinic->id, 'type' => 'message', 'amount' => -10]);
    }

    public function test_no_credit_means_nothing_is_sent(): void
    {
        Http::fake();

        $clinic = $this->clinic(['credit' => 5]);
        $a      = $this->appointment($clinic);

        $this->actingAs($this->userFor($clinic))->post("/appointments/{$a->id}/send");

        $this->assertSame('blocked', $a->fresh()->whatsapp_status);
        $this->assertEquals(5.00, (float) $clinic->fresh()->credit_balance);
        Http::assertNothingSent();
    }

    public function test_clinic_that_does_not_want_whatsapp_just_saves_appointments(): void
    {
        Http::fake();

        $clinic = $this->clinic(['whatsapp_enabled' => false]);
        $user   = $this->userFor($clinic);

        $this->actingAs($user)->post('/appointments', [
            'customer_name' => 'Ahmed', 'phone' => '0300 1234567',
            'appointment_date' => '2026-12-20', 'appointment_time' => '10:00',
        ])->assertRedirect();

        $a = Appointment::firstOrFail();

        // saved, visible in the dashboard, and no WhatsApp anywhere
        $this->actingAs($user)->get("/appointments/{$a->id}")->assertOk()->assertSee('Ahmed')->assertDontSee('Send on WhatsApp');
        $this->actingAs($user)->get('/appointments')->assertOk()->assertSee('Ahmed')->assertDontSee('Not sent yet');
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Ahmed')->assertDontSee('WhatsApp sent');

        // a crafted request does not send, does not charge and does not mark the appointment as failed
        $this->actingAs($user)->post("/appointments/{$a->id}/send")->assertRedirect();
        $this->assertSame('pending', $a->fresh()->whatsapp_status);
        $this->assertEquals(500.00, (float) $clinic->fresh()->credit_balance);
        Http::assertNothingSent();
    }

    public function test_free_trial_has_no_whatsapp_even_if_the_clinic_wants_it(): void
    {
        Http::fake();

        $clinic = $this->clinic(['status' => Clinic::TRIAL, 'whatsapp_enabled' => true]);
        $a      = $this->appointment($clinic);
        $user   = $this->userFor($clinic);

        $this->assertFalse($clinic->usesWhatsApp());
        $this->actingAs($user)->get("/appointments/{$a->id}")->assertOk()->assertDontSee('Send on WhatsApp');
        $this->actingAs($user)->post("/appointments/{$a->id}/send")->assertRedirect();

        $this->assertSame('pending', $a->fresh()->whatsapp_status);
        $this->assertEquals(500.00, (float) $clinic->fresh()->credit_balance);
        Http::assertNothingSent();
    }

    public function test_paid_clinic_can_choose_whatsapp_but_a_trial_clinic_cannot(): void
    {
        $paid  = $this->clinic(['whatsapp_enabled' => false]);
        $trial = $this->clinic(['status' => Clinic::TRIAL, 'whatsapp_enabled' => false]);

        $this->actingAs($this->userFor($paid))->put('/settings/whatsapp', ['whatsapp_enabled' => 1])->assertRedirect();
        $this->assertTrue($paid->fresh()->usesWhatsApp());

        $this->actingAs($this->userFor($trial))->put('/settings/whatsapp', ['whatsapp_enabled' => 1]);
        $this->assertFalse($trial->fresh()->whatsapp_enabled);
    }

    public function test_admin_block_stops_whatsapp_even_if_the_clinic_wants_it(): void
    {
        Http::fake();

        $clinic = $this->clinic(['whatsapp_blocked' => true]);
        $a      = $this->appointment($clinic);

        $this->assertFalse($clinic->usesWhatsApp());
        $this->actingAs($this->userFor($clinic))->post("/appointments/{$a->id}/send");
        Http::assertNothingSent();
    }

    public function test_charge_is_refunded_when_meta_fails(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 131030, 'message' => 'nope']], 400)]);

        $clinic = $this->clinic();
        $a      = $this->appointment($clinic);

        $this->actingAs($this->userFor($clinic))->post("/appointments/{$a->id}/send");

        $this->assertSame('failed', $a->fresh()->whatsapp_status);
        $this->assertEquals(500.00, (float) $clinic->fresh()->credit_balance);
        $this->assertDatabaseHas('credit_transactions', ['clinic_id' => $clinic->id, 'type' => 'refund']);
    }

    /* ---------------- voice ---------------- */

    private function fakeGroq(array $payload): void
    {
        Http::fake(['api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode($payload)]]],
        ], 200)]);
    }

    public function test_voice_text_becomes_appointment_fields_and_is_charged_once(): void
    {
        $date = now(config('saas.timezone'))->addDay()->format('Y-m-d');

        $this->fakeGroq(['patient_name' => 'Ahmed', 'phone' => '0300 1234567', 'date' => $date, 'time' => '10:00', 'reason' => 'dental checkup']);

        $clinic = $this->clinic();

        $this->actingAs($this->userFor($clinic))
            ->postJson('/voice/parse', ['text' => 'Ahmed kal subah dus baje dental checkup 0300 1234567'])
            ->assertOk()
            ->assertJsonPath('fields.customer_name', 'Ahmed')
            ->assertJsonPath('fields.phone', '+923001234567')
            ->assertJsonPath('fields.appointment_date', $date)
            ->assertJsonPath('fields.appointment_time', '10:00')
            ->assertJsonPath('missing', []);

        $this->assertEquals(498.00, (float) $clinic->fresh()->credit_balance);
        $this->assertDatabaseHas('credit_transactions', ['clinic_id' => $clinic->id, 'type' => 'voice']);
    }

    public function test_missing_values_are_reported_not_invented(): void
    {
        $this->fakeGroq(['patient_name' => 'Ahmed', 'phone' => null, 'date' => null, 'time' => '10:00', 'reason' => null]);

        $this->actingAs($this->userFor($this->clinic()))
            ->postJson('/voice/parse', ['text' => 'Ahmed dus baje'])
            ->assertOk()
            ->assertJsonPath('fields.phone', '')
            ->assertJsonPath('fields.appointment_date', '')
            ->assertJsonFragment(['missing' => ['phone', 'appointment_date']]);
    }

    public function test_voice_stops_when_credit_is_finished(): void
    {
        Http::fake();

        $clinic = $this->clinic(['credit' => 1]);

        $this->actingAs($this->userFor($clinic))->postJson('/voice/parse', ['text' => 'hello'])->assertStatus(402);

        Http::assertNothingSent();
        $this->assertEquals(1.00, (float) $clinic->fresh()->credit_balance);
    }

    public function test_voice_charge_is_refunded_when_groq_fails(): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['error' => ['message' => 'down']], 500)]);

        $clinic = $this->clinic();

        $this->actingAs($this->userFor($clinic))->postJson('/voice/parse', ['text' => 'hello'])->assertStatus(502);

        $this->assertEquals(500.00, (float) $clinic->fresh()->credit_balance);
    }

    /* ---------------- structured message ---------------- */

    public function test_message_is_built_from_the_clinic_profile(): void
    {
        $clinic = $this->clinic();
        $a      = $this->appointment($clinic)->load('clinic');
        $msg    = AppointmentMessage::for($a);

        $this->assertSame('09:45 AM', $msg->arriveBy());

        $text = $msg->text();
        $this->assertStringContainsString('Smile Dental', $text);
        $this->assertStringContainsString('Doctor: Dr. Ali', $text);
        $this->assertStringContainsString('Please arrive by: 09:45 AM', $text);
        $this->assertStringContainsString('Bring previous reports.', $text);
        $this->assertStringContainsString('Main Road, Lahore', $text);

        $params = $msg->templateParams();
        $this->assertCount(8, $params);
        $this->assertSame('Ahmed', $params[0]);
    }

    public function test_template_variables_never_contain_new_lines_or_empty_values(): void
    {
        $this->assertSame('a b c', AppointmentMessage::clean("a\n\n  b\tc"));
        $this->assertSame('-', AppointmentMessage::clean("  \n "));
        $this->assertSame('-', AppointmentMessage::clean(null));
    }

    /* ---------------- admin controls ---------------- */

    public function test_admin_can_top_up_charge_extend_and_switch_things(): void
    {
        $clinic = $this->clinic(['credit' => 0]);
        $admin  = $this->admin();

        $this->actingAs($admin)->post("/admin/clinics/{$clinic->id}/topup", ['amount' => 5000, 'note' => 'December advance'])->assertRedirect();
        $this->assertEquals(5000.00, (float) $clinic->fresh()->credit_balance);

        $this->actingAs($admin)->post("/admin/clinics/{$clinic->id}/charge", ['amount' => 6000, 'note' => 'Monthly fee'])->assertRedirect();
        $this->assertEquals(-1000.00, (float) $clinic->fresh()->credit_balance);
        $this->assertFalse($clinic->fresh()->hasCreditForMessage());

        $this->actingAs($admin)->post("/admin/clinics/{$clinic->id}/whatsapp")->assertRedirect();
        $this->assertTrue($clinic->fresh()->whatsapp_blocked);

        $this->actingAs($admin)->post("/admin/clinics/{$clinic->id}/status", ['status' => 'suspended', 'suspended_reason' => 'Fee not paid'])->assertRedirect();
        $this->assertTrue($clinic->fresh()->isSuspended());

        $this->actingAs($admin)->post("/admin/clinics/{$clinic->id}/extend", ['months' => 3])->assertRedirect();
        $this->assertTrue($clinic->fresh()->valid_until->isFuture());
    }

    public function test_expired_subscription_blocks_whatsapp(): void
    {
        Http::fake();

        $clinic = $this->clinic(['valid_until' => now()->subDays(2)->toDateString()]);
        $a      = $this->appointment($clinic);

        $this->actingAs($this->userFor($clinic))->post("/appointments/{$a->id}/send");

        $this->assertSame('pending', $a->fresh()->whatsapp_status);
        $this->assertEquals(500.00, (float) $clinic->fresh()->credit_balance);
        Http::assertNothingSent();
    }

    public function test_removed_clinic_can_be_restored_and_keeps_its_history(): void
    {
        $clinic = $this->clinic();
        $admin  = $this->admin();

        $this->actingAs($admin)->delete("/admin/clinics/{$clinic->id}")->assertRedirect('/admin/clinics');
        $this->assertSoftDeleted('clinics', ['id' => $clinic->id]);
        $this->assertDatabaseHas('credit_transactions', ['clinic_id' => $clinic->id]);

        $this->actingAs($admin)->post("/admin/clinics/{$clinic->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted('clinics', ['id' => $clinic->id]);
    }

    public function test_the_patient_link_page_shows_clinic_information(): void
    {
        $a = $this->appointment($this->clinic());

        $this->get('/a/' . $a->public_token)->assertOk()
            ->assertSee('Smile Dental')->assertSee('Dr. Ali')->assertSee('09:45 AM')->assertSee('Main Road, Lahore');
    }

    public function test_doctors_are_optional_at_signup(): void
    {
        $clinic = $this->clinic(['doctors' => null]);
        $this->assertSame([], $clinic->doctorList());
        $this->assertNull($this->appointment($clinic)->doctorName());
    }

    public function test_single_doctor_is_used_and_many_doctors_need_a_choice(): void
    {
        $one = $this->clinic(['doctors' => 'Dr. Ali']);
        $this->assertSame('Dr. Ali', $this->appointment($one)->doctorName());

        $many = $this->clinic(['doctors' => "Dr. Ali\nDr. Sara\n\n Dr. Ali "]);
        $this->assertSame(['Dr. Ali', 'Dr. Sara'], $many->doctorList());
        $this->assertNull($this->appointment($many)->doctorName());

        $a = $this->appointment($many);
        $a->update(['doctor_name' => 'Dr. Sara']);
        $this->assertSame('Dr. Sara', $a->fresh()->doctorName());
    }

    public function test_appointment_doctor_must_belong_to_the_clinic(): void
    {
        $clinic = $this->clinic(['doctors' => "Dr. Ali\nDr. Sara"]);
        $user   = $this->userFor($clinic);
        $base   = ['customer_name' => 'Ahmed', 'phone' => '03001234567', 'appointment_date' => now()->addDay()->toDateString(), 'appointment_time' => '10:00'];

        $this->actingAs($user)->post('/appointments', $base + ['doctor_name' => 'Dr. Nobody'])->assertSessionHasErrors('doctor_name');
        $this->actingAs($user)->post('/appointments', $base + ['doctor_name' => 'Dr. Sara'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointments', ['customer_name' => 'Ahmed', 'doctor_name' => 'Dr. Sara']);
    }

    private function stripeOn(): void
    {
        config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_test', 'saas.currency' => 'usd']);
    }

    public function test_checkout_sends_the_clinic_to_stripe_and_creates_a_pending_payment(): void
    {
        $this->stripeOn();
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/pay/cs_test_1'])]);
        $clinic = $this->clinic(['status' => Clinic::TRIAL]);

        $this->actingAs($this->userFor($clinic))->post('/billing/checkout', ['kind' => 'plan', 'plan' => 'basic'])
            ->assertRedirect('https://checkout.stripe.com/pay/cs_test_1');

        $this->assertDatabaseHas('payments', ['clinic_id' => $clinic->id, 'provider_ref' => 'cs_test_1', 'status' => 'pending', 'plan_key' => 'basic']);
        $this->assertSame(Clinic::TRIAL, $clinic->fresh()->status); // nothing is given before the payment is confirmed
    }

    public function test_returning_from_stripe_gives_the_plan_once_and_switches_whatsapp_on(): void
    {
        $this->stripeOn();
        $clinic = $this->clinic(['status' => Clinic::TRIAL, 'whatsapp_enabled' => false, 'credit' => 50]);
        $user   = $this->userFor($clinic);
        $pay    = \App\Models\Payment::create(['clinic_id' => $clinic->id, 'provider_ref' => 'cs_test_2', 'kind' => 'plan', 'plan_key' => 'basic', 'amount' => 1500, 'currency' => 'usd', 'credit' => 500, 'days' => 30]);
        Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_2' => Http::response(['payment_status' => 'paid'])]);

        $this->actingAs($user)->get('/billing/success?session_id=cs_test_2')->assertRedirect('/billing');
        $this->actingAs($user)->get('/billing/success?session_id=cs_test_2')->assertRedirect('/billing'); // again: no double credit

        $c = $clinic->fresh();
        $this->assertSame(Clinic::ACTIVE, $c->status);
        $this->assertTrue($c->usesWhatsApp());
        $this->assertEquals(550.0, (float) $c->credit_balance);
        $this->assertTrue($pay->fresh()->isPaid());
    }

    public function test_unpaid_session_gives_nothing(): void
    {
        $this->stripeOn();
        $clinic = $this->clinic(['status' => Clinic::TRIAL, 'credit' => 50]);
        \App\Models\Payment::create(['clinic_id' => $clinic->id, 'provider_ref' => 'cs_test_3', 'kind' => 'plan', 'plan_key' => 'basic', 'amount' => 1500, 'currency' => 'usd', 'credit' => 500, 'days' => 30]);
        Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_3' => Http::response(['payment_status' => 'unpaid'])]);

        $this->actingAs($this->userFor($clinic))->get('/billing/success?session_id=cs_test_3');

        $this->assertSame(Clinic::TRIAL, $clinic->fresh()->status);
        $this->assertEquals(50.0, (float) $clinic->fresh()->credit_balance);
    }

    public function test_webhook_needs_a_valid_signature_and_pays_once(): void
    {
        $this->stripeOn();
        $clinic = $this->clinic(['credit' => 100]);
        \App\Models\Payment::create(['clinic_id' => $clinic->id, 'provider_ref' => 'cs_test_4', 'kind' => 'topup', 'amount' => 300, 'currency' => 'usd', 'credit' => 300]);
        $body = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_test_4', 'payment_status' => 'paid']]]);
        $t    = time();
        $sig  = 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $body, 'whsec_test');

        $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't=' . $t . ',v1=bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->assertEquals(100.0, (float) $clinic->fresh()->credit_balance);

        foreach ([1, 2] as $_) {
            $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        }
        $this->assertEquals(400.0, (float) $clinic->fresh()->credit_balance);
    }

    public function test_whatsapp_off_prompt_is_shown_on_a_paid_clinic_with_whatsapp_off(): void
    {
        $clinic = $this->clinic(['whatsapp_enabled' => false]);
        $a      = $this->appointment($clinic);

        $this->actingAs($this->userFor($clinic))->get("/appointments/{$a->id}")->assertOk()->assertSee('Turn on WhatsApp');
    }

    public function test_clinic_can_turn_whatsapp_on_from_the_appointment_page(): void
    {
        $clinic = $this->clinic(['whatsapp_enabled' => false]);
        $a      = $this->appointment($clinic);

        $this->actingAs($this->userFor($clinic))->from("/appointments/{$a->id}")
            ->put('/settings/whatsapp', ['whatsapp_enabled' => 1, 'back' => 1])->assertRedirect("/appointments/{$a->id}");

        $this->assertTrue($clinic->fresh()->usesWhatsApp());
    }
}
