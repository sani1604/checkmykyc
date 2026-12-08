@extends('layouts.dashboard')

@section('title', 'Webhooks')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Webhooks</h1>
        <p class="mt-1 text-sm text-slate-500">Signed (HMAC-SHA256) event deliveries to your endpoint — PRD §8.9.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-4">
            @forelse ($webhooks as $hook)
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $hook->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $hook->status }}</span>
                                <code class="truncate text-sm text-slate-700">{{ $hook->url }}</code>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($hook->events ?? [] as $event)
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $event }}</span>
                                @endforeach
                            </div>
                            <p class="mt-2 text-xs text-slate-400">
                                Last delivery: {{ $hook->last_delivery_at?->diffForHumans() ?? 'never' }}
                                · Failures: {{ $hook->failure_count }}
                                · Secret: <code>{{ substr($hook->secret, 0, 10) }}…</code>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('dashboard.webhooks.test', $hook) }}">
                                @csrf
                                <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Test-fire</button>
                            </form>
                            <form method="POST" action="{{ route('dashboard.webhooks.update', $hook) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="{{ $hook->status === 'active' ? 'paused' : 'active' }}">
                                @foreach ($hook->events ?? [] as $event)<input type="hidden" name="events[]" value="{{ $event }}">@endforeach
                                <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    {{ $hook->status === 'active' ? 'Pause' : 'Activate' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('dashboard.webhooks.destroy', $hook) }}"
                                  onsubmit="return confirm('Delete this webhook?')">
                                @csrf @method('DELETE')
                                <button class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-400">
                    No webhooks yet. Add one on the right — you'll receive signed JSON events for the triggers you choose.
                </div>
            @endforelse
        </div>

        <form method="POST" action="{{ route('dashboard.webhooks.store') }}" class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Add webhook</h2>

            <div class="mt-4">
                <label class="block text-sm font-medium text-slate-700">Endpoint URL</label>
                <input type="url" name="url" value="{{ old('url') }}" required placeholder="https://your-app.com/webhooks"
                       class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('url')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>

            <fieldset class="mt-4">
                <legend class="text-sm font-medium text-slate-700">Events</legend>
                <div class="mt-2 space-y-2">
                    @foreach ($events as $event)
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="events[]" value="{{ $event }}"
                                   @checked(in_array($event, old('events', []))) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            {{ $event }}
                        </label>
                    @endforeach
                </div>
                @error('events')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
            </fieldset>

            <button class="mt-5 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Create webhook
            </button>
            <p class="mt-3 text-xs leading-5 text-slate-400">
                Verify deliveries with <code>HMAC-SHA256(payload, secret)</code> in the
                <code>X-CheckYourKYC-Signature</code> header (<code>sha256=…</code>). The secret is shown once.
            </p>
        </form>
    </div>
@endsection
