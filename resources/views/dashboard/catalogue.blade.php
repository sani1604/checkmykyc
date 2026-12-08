@extends('layouts.dashboard')

@section('title', 'API Catalogue')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">API Catalogue</h1>
        <p class="text-sm text-slate-500">What's available to your organisation — with per-call pricing.</p>
    </div>

    @forelse ($categories as $category)
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">{{ $category->name }}</h2>
                @if ($category->description)<p class="text-sm text-slate-500">{{ $category->description }}</p>@endif
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($category->services as $service)
                    <li class="flex items-center justify-between px-5 py-4">
                        <div>
                            <p class="font-medium text-slate-800">{{ $service->name }}</p>
                            <p class="font-mono text-xs text-slate-400">{{ strtoupper($service->method) }} {{ $service->endpoint }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-slate-900">₹{{ rtrim(rtrim(number_format((float) $service->base_price, 2), '0'), '.') }}<span class="text-xs font-normal text-slate-400">/call</span></p>
                            <span class="text-xs {{ $service->status === 'enabled' ? 'text-emerald-600' : 'text-slate-400' }}">{{ $service->status }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-slate-400">
            The catalogue is being populated — check back shortly.
        </div>
    @endforelse
</div>
@endsection
