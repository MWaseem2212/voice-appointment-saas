# WhatsApp (Meta Cloud API) setup

The company has ONE Meta account. All clinics send through it, and each clinic pays the company from its prepaid credit.

1. developers.facebook.com -> **Create App** -> use case **Connect with customers through WhatsApp**
2. App Dashboard -> **WhatsApp -> API Setup**
3. **From** = Meta's test number. Copy the **Phone number ID**
4. **To** -> **Manage phone number list**: add and verify your WhatsApp number (max 5 numbers in test mode)
5. **Generate access token** (the temporary token lasts about 24 hours; for a permanent one create a System User token)
6. `.env`: `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_PUBLIC_URL` (the https ngrok address), then `php artisan config:clear`
7. Test: `php artisan whatsapp:test 923001234567`
8. From your phone send **"hi"** to the test number (opens the 24 hour chat window)
9. In the app: admin switches WhatsApp ON for the clinic and adds credit, then the clinic can send.

## Template mode (needed in production, when the patient has not written to you first)

WhatsApp Manager -> Message templates -> Create. Category **Utility**, name `appointment_details_v2`, language English.

Body (8 variables):

```
Hello {{1}}, your appointment at {{2}} is confirmed.

Doctor: {{3}}
Date and time: {{4}}
Please arrive by: {{5}}
Note: {{6}}
Address: {{7}}
Details: {{8}}

Thank you.
```

Sample values for the Meta form: Ahmed / Smile Dental / Dr. Ali / Wed, 09 Dec 2026 at 10:00 AM / 09:45 AM / Please bring previous reports / Main Road Lahore / https://example.com/a/abc

After Meta approves it, `.env`:

```
WHATSAPP_MODE=template
WHATSAPP_TEMPLATE_NAME=appointment_details_v2
```

The app fills the 8 variables from the patient and the clinic information, removes new lines and empty values (Meta rejects them).
