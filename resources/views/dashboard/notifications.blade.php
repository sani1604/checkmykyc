@extends('layouts.dashboard')

@section('title', 'Notifications')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Notifications</h1>
            <p class="mt-1 text-sm text-slate-500">Account activity, API key events and wallet updates.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->count() > 0)
            <form method="POST" action="{{ route('dashboard.notifications.readAll') }}">
                @csrf
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                    Mark all read
                </button>
            </form>
        @endif
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Notification</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Received</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($notifications as $n)
                    <tr class="{{ $n->read_at ? 'bg-white' : 'bg-indigo-50/40' }}">
                        <td class="px-5 py-3.5">
                            <p class="{{ $n->read_at ? 'text-slate-600' : 'font-medium text-slate-900' }}">
                                {{ $n->data['message'] ?? class_basename($n->type) }}
                            </p>
                            @if (! empty($n->data['note']))
                                <p class="mt-0.5 text-xs text-slate-400">{{ $n->data['note'] }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($n->read_at)
                                <span class="text-xs text-slate-400">Read</span>
                            @else
                                <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700">Unread</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-500">{{ $n->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-5 py-10 text-center text-sm text-slate-400">
                            No notifications yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
@endsection
