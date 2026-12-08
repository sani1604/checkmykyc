@component('mail::message')
# Reset your password

Hi {{ $name }},

We received a request to reset the password for your CheckYourKYC account.

@component('mail::button', ['url' => $url])
Reset password
@endcomponent

If you didn't request this, no action is needed — your password stays unchanged. The link expires in 60 minutes.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
