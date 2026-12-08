@extends('layouts.dashboard')

@section('title', 'Team Members')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Team Members</h1>
        <p class="mt-1 text-sm text-slate-500">Invite colleagues and assign roles — owner, admin, developer, viewer (PRD §8.10).</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ session('status') }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Member</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Joined</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach ($members as $member)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="font-medium text-slate-800">{{ $member->name }}
                                    @if ($member->id === auth()->id())
                                        <span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-600">you</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-400">{{ $member->email }}</div>
                            </td>
                            <td class="px-5 py-3">
                                @if ($member->id === auth()->id())
                                    <span class="text-slate-600">{{ $member->role }}</span>
                                @else
                                    <form method="POST" action="{{ route('dashboard.team.update', $member) }}" class="flex items-center gap-2">
                                        @csrf @method('PUT')
                                        <select name="role" class="rounded-lg border-slate-300 py-1 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @foreach ($roles as $role)
                                                <option value="{{ $role }}" @selected($member->role === $role)>{{ $role }}</option>
                                            @endforeach
                                        </select>
                                        <button class="text-xs font-semibold text-indigo-600 hover:underline">Save</button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $member->created_at?->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-right">
                                @if ($member->id !== auth()->id())
                                    <form method="POST" action="{{ route('dashboard.team.destroy', $member) }}"
                                          onsubmit="return confirm('Remove {{ $member->name }} from the team?')">
                                        @csrf @method('DELETE')
                                        <button class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('dashboard.team.store') }}" class="h-fit rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Invite member</h2>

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
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role') === $role)>{{ $role }}</option>
                        @endforeach
                    </select>
                    @error('role')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <button class="mt-5 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Send invitation
            </button>
            <p class="mt-3 text-xs leading-5 text-slate-400">
                The invitee receives an email with a temporary password. Owners and admins can only be invited by an owner.
            </p>
        </form>
    </div>
@endsection
