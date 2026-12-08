@component('mail::message')
# A new API key was created

Hi {{ $name }},

An API key was just created on your account:

@component('mail::panel')
**Name:** {{ $key->name }}<br>
**Type:** {{ strtoupper($key->type->value) }}<br>
**Key prefix:** `{{ $key->key_prefix }}…`
@endcomponent

For security, the full key is displayed **only once** in the dashboard right after creation — we store only a SHA-256 hash. If you lost it, revoke this key and generate a new one.

@component('mail::button', ['url' => url('/dashboard/api-keys')])
Manage API keys
@endcomponent

If you didn't create this key, revoke it immediately and contact [support@checkyourkyc.in](mailto:support@checkyourkyc.in).

Thanks,<br>
{{ config('app.name') }}
@endcomponent
