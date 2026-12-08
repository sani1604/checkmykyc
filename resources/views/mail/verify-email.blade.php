@component('mail::message')
# Verify your email address

Hi {{ $name }},

Thanks for signing up for **CheckYourKYC**. Please confirm your email address so we can activate your account and keep it secure.

@component('mail::button', ['url' => $url])
Verify email address
@endcomponent

If the button doesn't work, copy and paste this link into your browser:

{{ $url }}

This link expires in 60 minutes. If you didn't create this account, you can safely ignore this email.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
