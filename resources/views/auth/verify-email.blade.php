@extends('layouts.app')

@section('title', 'Verify email')

@section('content')
<div class="mx-auto max-w-md px-4 py-16 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-xl">✉️</div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Verify your email</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            We've emailed <strong>{{ auth()->user()->email }}</strong> a verification link.
            Click it to unlock your dashboard and start using your trial.
        </p>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-inset ring-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="text-sm font-medium text-slate-500 hover:text-slate-700">Sign out</button>
        </form>
    </div>
</div>
@endsection
