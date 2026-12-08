@component('mail::message')
# Welcome to CheckYourKYC 🎉

Hi {{ $name }},

Your account for **{{ $organisation }}** is ready. Here's what you get with your trial:

- **₹500 trial credit** — enough for **100 checks**
- **Valid for 30 days** — no card required to start
- **One unified API** — PAN, GSTIN, CIN and more behind a single key

## Next steps

1. **Verify your email** — confirm your address to unlock the dashboard.
2. **Grab your test API key** — create it from *API Keys* in the dashboard (shown once, keep it safe).
3. **Make your first call** — try the API Playground with your test key.

@component('mail::button', ['url' => url('/dashboard')])
Open dashboard
@endcomponent

Questions? Just reply to this email or write to us at [support@checkyourkyc.in](mailto:support@checkyourkyc.in).

Thanks,<br>
{{ config('app.name') }} — Verification, simplified.
@endcomponent
