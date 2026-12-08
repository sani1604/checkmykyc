@extends('layouts.dashboard')

@section('title', 'Team & Permissions')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Team &amp; Permissions</h1>
            <p class="mt-1 text-sm text-slate-500">Platform staff — invite operations/finance users and assign roles (PRD §7.14).</p>
        </div>
        <a href="{{ route('admin.overview') }}" class="text-sm font-medium text-indigo-600 hover:underline">← Admin dashboard</a>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-800">Staff accounts</h2>
                </div>
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Name</th>
                            <th class="px-5 py-2.5">Email</th>
                            <th class="px-5 py-2.5">Role</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($members as $member)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $member->name }}
                                    @if ($member->id === auth()->id())
                                        <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600">you</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $member->email }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ $member->getRoleNames()->first() ?? $member->role }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($member->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.team.update-role', $member) }}" class="flex items-center justify-end gap-2">
                                            @csrf @method('PUT')
                                            <select name="role" class="rounded-lg border-slate-300 py-1 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                @foreach (['super_admin', 'operations_manager', 'finance_manager', 'customer'] as $role)
                                                    <option value="{{ $role }}" @selected(($member->getRoleNames()->first() ?? $member->role) === $role)>{{ $role }}</option>
                                                @endforeach
                                            </select>
                                            <button class="text-xs font-semibold text-indigo-600 hover:underline">Update</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
                    <h2 class="text-sm font-semibold text-slate-800">Recent customer users</h2>
                </div>
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($customers as $c)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-slate-800">{{ $c->name }}</span>
                                    <span class="ml-2 text-xs text-slate-400">{{ $c->email }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $c->organisation?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right text-xs text-slate-400">{{ $c->role ?? 'member' }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-6 text-center text-sm text-slate-400">No customer users.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.team.store') }}" class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Invite staff member</h2>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Name</label>
                    <input name="name" value="{{ old('name') }}" required
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Role</label>
                    <select name="role" class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="operations_manager" @selected(old('role') === 'operations_manager')>operations_manager</option>
                        <option value="finance_manager" @selected(old('role') === 'finance_manager')>finance_manager</option>
                    </select>
                    @error('role')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <button class="mt-5 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Send invitation
            </button>
            <p class="mt-3 text-xs leading-5 text-slate-400">
                operations_manager: providers, mappings, logs — no pricing.<br>
                finance_manager: wallets, transactions, pricing — no routing edits.
            </p>
        </form>
    </div>
@endsection
