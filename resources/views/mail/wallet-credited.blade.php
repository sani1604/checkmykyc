@component('mail::message')
# Your wallet was credited

Hi {{ $name }},

A credit was applied to your CheckYourKYC wallet:

@component('mail::panel')
**Amount:** ₹{{ number_format($amount, 2) }}<br>
**New balance:** ₹{{ number_format($balance, 2) }}@if($note)<br>**Note:** {{ $note }}@endif
@endcomponent

Use this balance to make API calls — each API has its own per-call price shown in the catalogue.

@component('mail::button', ['url' => url('/dashboard/wallet')])
View wallet
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
