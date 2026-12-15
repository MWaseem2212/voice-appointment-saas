# Voice Appointment SaaS

A multi-tenant Laravel SaaS for clinics and hospitals. A clinic signs up, **speaks** an appointment (Urdu, Roman Urdu or English), checks an editable preview, saves it, and can send a structured **WhatsApp** message to the patient. The admin manages clinics, trials and prepaid credit.

## Features
- Self sign-up with a free trial (days and credit set by the admin)
- Voice appointments: Groq Whisper (speech to text) + LLM (text to fields), editable preview
- Zero, one or many doctors per clinic
- Optional WhatsApp messages (Meta Cloud API), built from the clinic profile
- Prepaid credit ledger: charged before sending, refunded on failure
- Stripe Checkout for plans and credit (optional)
- Admin panel: suspend, remove and restore clinics, extend subscriptions, add credit
- Strict per-clinic data isolation

## Tech stack
Laravel 13 (PHP 8.4), Blade, Tailwind (CDN), SQLite, Groq API, Meta WhatsApp Cloud API, Stripe, PHPUnit

## Run locally
```bash
git clone https://github.com/YOUR-USERNAME/voice-appointment-saas.git
cd voice-appointment-saas
composer install
cp .env.example .env
php artisan key:generate
# set GROQ_API_KEY in .env
php artisan migrate --seed
php artisan serve
```
Open http://localhost:8000. Admin login: `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env` (change the password after the first login). Clinics register at `/register`.

## Configuration
Settings are listed in `.env.example`. Never commit your real `.env`.
- WhatsApp setup: [WHATSAPP_SETUP.md](WHATSAPP_SETUP.md)
- Stripe: set `STRIPE_SECRET` (and `STRIPE_WEBHOOK_SECRET` for `/stripe/webhook`); plans are in `config/saas.php`

## Tests
```bash
php artisan test
```

## Roadmap
A separate Python AI service with agents (voice booking, WhatsApp assistant), evaluation, tracing and Docker deployment.
