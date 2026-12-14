<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="CheckYourKYC — one unified API and guided client onboarding for KYC, GST and business verification across India.">
    <title>@hasSection('title') @yield('title') — {{ config('app.name') }} @else {{ config('app.name') }} — Verify clients in minutes @endif</title>
    @include('partials.vite-assets')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 font-bold text-white shadow-sm">CY</span>
                <span class="text-lg font-semibold tracking-tight text-slate-900">CheckYourKYC</span>
            </a>

            <nav class="hidden items-center gap-1 text-sm font-medium md:flex" x-data="{ docsOpen: false }">
                <a href="{{ route('home') }}#features" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">Features</a>
                <a href="{{ route('home') }}#journey" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">Onboarding</a>
                <a href="{{ route('pricing') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">Pricing</a>

                {{-- API documentation menu --}}
                <div class="relative" @click.outside="docsOpen = false">
                    <button type="button" @click="docsOpen = !docsOpen"
                            class="flex items-center gap-1 rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                            :class="docsOpen && 'bg-slate-100 text-slate-900'">
                        API Docs
                        <svg class="h-3.5 w-3.5 transition" :class="docsOpen && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div x-show="docsOpen" x-transition.opacity.duration.150ms x-cloak
                         class="absolute left-0 top-full mt-2 w-72 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                        <a href="{{ route('docs.public') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-slate-900 hover:bg-indigo-50 hover:text-indigo-700">
                            Documentation overview
                            <span class="block text-xs font-normal text-slate-500">Auth, errors, rate limits, webhooks</span>
                        </a>
                        <div class="my-1 border-t border-slate-100"></div>
                        <p class="px-3 pb-1 pt-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Endpoints</p>
                        <a href="{{ route('docs.public') }}#pan-verify" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">PAN Verification</a>
                        <a href="{{ route('docs.public') }}#gstin-verify" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">GSTIN Verification</a>
                        <a href="{{ route('docs.public') }}#gst-search" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">GST Search</a>
                        <a href="{{ route('docs.public') }}#company-verify" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">Company Verification</a>
                        <a href="{{ route('docs.public') }}#bank-verify" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">Bank Account Verify</a>
                        <div class="my-1 border-t border-slate-100"></div>
                        <a href="{{ route('docs.public') }}#errors" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">Error reference</a>
                        <a href="{{ route('docs.public') }}#playground" class="block rounded-lg px-3 py-1.5 text-sm text-slate-600 hover:bg-indigo-50 hover:text-indigo-700">Try it live →</a>
                    </div>
                </div>

                @auth
                    <a href="{{ url('/dashboard') }}" class="ml-2 rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">Sign in</a>
                    <a href="{{ route('register') }}" class="ml-2 rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">Start free trial</a>
                @endauth
            </nav>

            {{-- Mobile menu --}}
            <div class="md:hidden" x-data="{ open: false }">
                <button type="button" @click="open = !open" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">
                    Menu
                </button>
                <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                     class="absolute left-0 right-0 top-16 border-b border-slate-200 bg-white p-4 shadow-lg">
                    <a href="{{ route('home') }}#features" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Features</a>
                    <a href="{{ route('home') }}#journey" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Onboarding</a>
                    <a href="{{ route('pricing') }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Pricing</a>
                    <a href="{{ route('docs.public') }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">API Docs</a>
                    @auth
                        <a href="{{ url('/dashboard') }}" class="mt-2 block rounded-lg bg-indigo-600 px-3 py-2.5 text-center text-sm font-semibold text-white">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Sign in</a>
                        <a href="{{ route('register') }}" class="mt-2 block rounded-lg bg-indigo-600 px-3 py-2.5 text-center text-sm font-semibold text-white">Start free trial</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="flex items-center gap-2 font-semibold text-slate-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">CY</span>
                        CheckYourKYC
                    </div>
                    <p class="mt-3 max-w-xs text-sm leading-6 text-slate-500">
                        Verification, simplified. One unified API and a guided onboarding flow for KYC, GST and business verification across India.
                    </p>
                    <div class="mt-4 flex gap-2">
                        <span class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-500">ISO-style audit trail</span>
                        <span class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-500">Data in India</span>
                    </div>
                </div>

                <div>
                    <p class="text-sm font-semibold text-slate-900">Product</p>
                    <ul class="mt-3 space-y-2 text-sm text-slate-500">
                        <li><a href="{{ route('home') }}#features" class="hover:text-indigo-600">Features</a></li>
                        <li><a href="{{ route('home') }}#journey" class="hover:text-indigo-600">Client onboarding</a></li>
                        <li><a href="{{ route('pricing') }}" class="hover:text-indigo-600">Pricing</a></li>
                        <li><a href="{{ route('docs.public') }}" class="hover:text-indigo-600">API documentation</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-indigo-600">Sign in</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-sm font-semibold text-slate-900">API</p>
                    <ul class="mt-3 space-y-2 text-sm text-slate-500">
                        <li><a href="{{ route('docs.public') }}#pan-verify" class="hover:text-indigo-600">PAN Verification</a></li>
                        <li><a href="{{ route('docs.public') }}#gstin-verify" class="hover:text-indigo-600">GSTIN Verification</a></li>
                        <li><a href="{{ route('docs.public') }}#gst-search" class="hover:text-indigo-600">GST Search</a></li>
                        <li><a href="{{ route('docs.public') }}#company-verify" class="hover:text-indigo-600">Company Verification</a></li>
                        <li><a href="{{ route('docs.public') }}#errors" class="hover:text-indigo-600">Error reference</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-sm font-semibold text-slate-900">Contact</p>
                    <ul class="mt-3 space-y-2 text-sm text-slate-500">
                        <li><a href="mailto:support@checkyourkyc.in" class="font-medium text-indigo-600 hover:underline">support@checkyourkyc.in</a></li>
                        <li class="leading-6">
                            BSI Business Park, H-Block, 160,<br>
                            3rd Floor, 302, Sector-63,<br>
                            Noida, Uttar Pradesh 201301
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-3 border-t border-slate-100 pt-6 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ date('Y') }} CheckYourKYC. All rights reserved. Every API has its own per-call price.</p>
                <p>Made in India · GST compliant invoicing · <a href="mailto:support@checkyourkyc.in" class="hover:text-indigo-600">support@checkyourkyc.in</a></p>
            </div>
        </div>
    </footer>
</body>
</html>
