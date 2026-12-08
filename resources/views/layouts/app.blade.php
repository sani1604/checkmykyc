<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title') @yield('title') — {{ config('app.name') }} @else {{ config('app.name') }} — Verification, simplified @endif</title>
    @include('partials.vite-assets')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 font-bold text-white">CY</span>
                <span class="text-lg font-semibold tracking-tight text-slate-900">CheckYourKYC</span>
            </a>
            <nav class="flex items-center gap-1 text-sm font-medium sm:gap-2">
                <a href="{{ route('pricing') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100">Pricing</a>
                <a href="{{ route('docs.public') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100">Docs</a>
                @auth
                    <a href="{{ url('/dashboard') }}" class="ml-1 rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100">Sign in</a>
                    <a href="{{ route('register') }}" class="ml-1 rounded-lg bg-indigo-600 px-4 py-2 text-white shadow-sm hover:bg-indigo-500">Start free trial</a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10 text-sm text-slate-500 sm:px-6">
            <div class="flex flex-col gap-6 sm:flex-row sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 font-semibold text-slate-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">CY</span>
                        CheckYourKYC
                    </div>
                    <p class="mt-2 max-w-xs">Verification, simplified. One unified API for KYC, GST and business verification.</p>
                </div>
                <div class="text-sm leading-6">
                    <p class="font-medium text-slate-700">Support</p>
                    <p><a href="mailto:support@checkyourkyc.in" class="text-indigo-600 hover:underline">support@checkyourkyc.in</a></p>
                    <p class="mt-3 text-slate-500">
                        BSI Business Park, H-Block, 160,<br>
                        3rd Floor, 302, Sector-63,<br>
                        Noida, Uttar Pradesh 201301
                    </p>
                </div>
            </div>
            <p class="mt-8 border-t border-slate-100 pt-6 text-xs text-slate-400">
                © {{ date('Y') }} CheckYourKYC. All rights reserved. Every API has its own per-call price.
            </p>
        </div>
    </footer>
</body>
</html>
