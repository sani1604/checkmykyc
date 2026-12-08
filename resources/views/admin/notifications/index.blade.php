@extends('layouts.dashboard')

@section('title', 'Notifications')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Notifications</h1>
            <p class="mt-1 text-sm text-slate-500">Support tickets, platform events and the latest audit activity (PRD §7.14).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-4">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Support tickets</h2>
            @forelse ($tickets as $ticket)
                <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                    <p class="text-sm font-semibold text-amber-900">{{ $ticket->data['subject'] ?? 'Support ticket' }}</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-amber-800">{{ $ticket->data['body'] ?? '' }}</p>
                    <p class="mt-2 text-xs text-amber-600">{{ $ticket->created_at->format('d M Y, H:i') }}</p>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-400">
                    No support tickets.
                </div>
            @endforelse

            <h2 class="pt-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Other events</h2>
            @forelse ($other as $n)
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-sm text-slate-700">{{ $n->data['message'] ?? class_basename($n->type) }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-400">No other notifications.</p>
            @endforelse
        </div>

        <div>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Recent audit activity</h2>
            <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($audit as $entry)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ $entry->action }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $entry->entity }}{{ $entry->entity_id ? ' #'.$entry->entity_id : '' }}
                                        · by user {{ $entry->user_id ?? 'system' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right text-xs text-slate-400">
                                    {{ $entry->created_at->format('d M, H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-6 text-center text-sm text-slate-400">No audit entries yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
