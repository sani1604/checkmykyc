<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — {{ config('app.name') }}@else{{ config('app.name') }}@endif</title>
    @include('partials.vite-assets')
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="hidden w-60 shrink-0 flex-col border-r border-slate-200 bg-slate-900 text-slate-300 md:flex">
        <div class="flex h-16 items-center gap-2 border-b border-slate-800 px-5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">CY</span>
            <span class="font-semibold text-white">CheckYourKYC</span>
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4 text-sm font-medium">
            @php
                $nav = [
                    ['route' => 'dashboard.overview', 'label' => 'Overview', 'icon' => '▦'],
                    ['route' => 'dashboard.onboarding.index', 'label' => 'Client Onboarding', 'icon' => '🪪'],
                    ['route' => 'dashboard.catalogue.index', 'label' => 'API Catalogue', 'icon' => '☰'],
                    ['route' => 'dashboard.docs.index', 'label' => 'API Docs', 'icon' => '📖'],
                    ['route' => 'dashboard.playground.index', 'label' => 'Playground', 'icon' => '▶'],
                    ['route' => 'dashboard.api-keys.index', 'label' => 'API Keys', 'icon' => '🔑'],
                    ['route' => 'dashboard.wallet.index', 'label' => 'Wallet', 'icon' => '₹'],
                    ['route' => 'dashboard.transactions.index', 'label' => 'Transactions', 'icon' => '⇄'],
                    ['route' => 'dashboard.analytics.index', 'label' => 'Analytics', 'icon' => '📈'],
                    ['route' => 'dashboard.webhooks.index', 'label' => 'Webhooks', 'icon' => '🡒'],
                    ['route' => 'dashboard.team.index', 'label' => 'Team', 'icon' => '👥'],
                    ['route' => 'dashboard.notifications.index', 'label' => 'Notifications', 'icon' => '🔔'],
                    ['route' => 'dashboard.support.index', 'label' => 'Support', 'icon' => '💬'],
                    ['route' => 'dashboard.account.edit', 'label' => 'Account Settings', 'icon' => '⚙'],
                ];
            @endphp
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 transition {{ request()->routeIs($item['route']) ? 'bg-slate-800 text-white' : 'hover:bg-slate-800/60 hover:text-white' }}">
                    <span class="w-4 text-center opacity-70">{{ $item['icon'] }}</span>
                    {{ $item['label'] }}
                </a>
            @endforeach
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.overview') }}"
                   class="mt-4 flex items-center gap-3 rounded-lg px-3 py-2 transition {{ request()->routeIs('admin.overview') ? 'bg-indigo-600 text-white' : (request()->routeIs('admin.*') ? 'text-white' : 'hover:bg-slate-800/60 hover:text-white') }}">
                    <span class="w-4 text-center opacity-70">⚙</span>
                    Admin console
                </a>
                @if (request()->routeIs('admin.*'))
                    @php
                        $user = auth()->user();
                        $adminNav = array_values(array_filter([
                            ['route' => 'admin.overview', 'label' => 'Dashboard', 'roles' => ['super_admin', 'operations_manager', 'finance_manager']],
                            ['route' => 'admin.onboarding.index', 'label' => 'Onboarding Reviews', 'roles' => ['super_admin', 'operations_manager']],
                            ['route' => 'admin.providers.index', 'label' => 'Providers', 'roles' => ['super_admin', 'operations_manager']],
                            ['route' => 'admin.catalogue.index', 'label' => 'API Catalogue', 'roles' => ['super_admin', 'operations_manager']],
                            ['route' => 'admin.mappings.index', 'label' => 'Provider Mapping', 'roles' => ['super_admin', 'operations_manager']],
                            ['route' => 'admin.routing.index', 'label' => 'API Routing', 'roles' => ['super_admin', 'operations_manager']],
                            ['route' => 'admin.pricing.index', 'label' => 'Pricing & Markup', 'roles' => ['super_admin', 'finance_manager']],
                            ['route' => 'admin.customers.index', 'label' => 'Customers', 'roles' => ['super_admin', 'operations_manager', 'finance_manager']],
                            ['route' => 'admin.api-keys.index', 'label' => 'API Keys', 'roles' => ['super_admin', 'finance_manager']],
                            ['route' => 'admin.wallet.index', 'label' => 'Wallets', 'roles' => ['super_admin', 'finance_manager']],
                            ['route' => 'admin.transactions.index', 'label' => 'Transactions', 'roles' => ['super_admin', 'operations_manager', 'finance_manager']],
                            ['route' => 'admin.logs.index', 'label' => 'API Logs', 'roles' => ['super_admin', 'operations_manager', 'finance_manager']],
                            ['route' => 'admin.analytics.index', 'label' => 'Analytics', 'roles' => ['super_admin', 'operations_manager', 'finance_manager']],
                            ['route' => 'admin.notifications.index', 'label' => 'Notifications', 'roles' => ['super_admin', 'operations_manager', 'finance_manager']],
                            ['route' => 'admin.team.index', 'label' => 'Team & Permissions', 'roles' => ['super_admin']],
                            ['route' => 'admin.settings.index', 'label' => 'System Settings', 'roles' => ['super_admin']],
                        ], fn ($item) => $user->hasAnyRole($item['roles'])));
                    @endphp
                    <div class="ml-4 mt-1 max-h-[52vh] space-y-0.5 overflow-y-auto border-l border-slate-700 pl-3">
                        @foreach ($adminNav as $item)
                            <a href="{{ route($item['route']) }}"
                               class="block rounded-lg px-3 py-1.5 text-sm transition {{ request()->routeIs($item['route']) ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif
        </nav>
        <div class="border-t border-slate-800 px-5 py-4 text-xs text-slate-500">
            ₹500 trial = 100 checks / 30 days
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topbar --}}
        <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white md:hidden">CY</span>
                <div class="text-sm text-slate-500">
                    {{ auth()->user()->organisation?->name ?? config('app.name') }}
                    <span class="ml-2 rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-500">{{ auth()->user()->getRoleNames()->first() ?? 'user' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                {{-- Notifications bell --}}
                @php
                    $unread = auth()->user()->unreadNotifications()->latest()->take(5)->get();
                    $unreadCount = auth()->user()->unreadNotifications()->count();
                @endphp
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100">
                        🔔
                        @if ($unreadCount > 0)
                            <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount }}</span>
                        @endif
                    </button>
                    <div x-show="open" @click.outside="open = false" x-cloak
                         class="absolute right-0 z-20 mt-2 w-80 rounded-xl border border-slate-200 bg-white shadow-lg">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <span class="text-sm font-semibold text-slate-700">Notifications</span>
                            @if ($unreadCount > 0)
                                <form method="POST" action="{{ route('dashboard.notifications.readAll') }}">
                                    @csrf
                                    <button class="text-xs font-medium text-indigo-600 hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 overflow-y-auto">
                            @forelse ($unread as $n)
                                <div class="border-b border-slate-50 px-4 py-3 text-sm">
                                    <p class="text-slate-700">{{ $n->data['message'] ?? class_basename($n->type) }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
                                </div>
                            @empty
                                <p class="px-4 py-6 text-center text-sm text-slate-400">You're all caught up.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Sign out</button>
                </form>
            </div>
        </header>

        {{-- Content --}}
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-inset ring-rose-200">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
