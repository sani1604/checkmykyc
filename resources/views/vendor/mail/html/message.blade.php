<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{{ $slot }}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{{ $subcopy }}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} <strong>CheckYourKYC</strong> — Verification, simplified.<br>
BSI Business Park, H-Block, 160, 3rd Floor, 302, Sector-63, Noida, Uttar Pradesh 201301<br>
<a href="mailto:support@checkyourkyc.in">support@checkyourkyc.in</a>
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
