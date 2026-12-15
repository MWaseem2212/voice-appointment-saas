# Voice Appointments (SaaS demo)

Clinics sign up, speak an appointment, check an editable preview, create it, and then choose to send it on WhatsApp.
The company (admin) manages clinics: status, WhatsApp on/off, subscription, prepaid credit.

Start here: **GUIDE.md** (step by step run and demo).

- Laravel 13 (PHP 8.4), SQLite, Tailwind CDN
- Groq: Whisper (speech to text) and a chat model (turns words into appointment fields)
- WhatsApp: Meta Cloud API (see WHATSAPP_SETUP.md)
- Not in this demo (add for production): payment gateway, MySQL/PostgreSQL, email (password reset), Meta delivery webhook
