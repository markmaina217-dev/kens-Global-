@extends('layouts.app')

@section('title', 'Choose a new password | Kens Global Workforce')

@section('content')
<main class="flex min-h-screen items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md">
        <a href="{{ route('login') }}" class="mb-8 flex items-center justify-center gap-3" aria-label="Kens Global Workforce sign in">
            <span class="grid size-12 place-items-center rounded-2xl bg-slate-950 text-xl font-black text-amber-400">K</span>
            <span class="text-left text-lg font-extrabold leading-tight text-slate-950">Kens Global<br><span class="text-xs font-semibold tracking-[0.2em] text-slate-500">WORKFORCE</span></span>
        </a>
        <div class="rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 sm:p-9">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-600">Account recovery</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">Choose a new password</h1>
            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required autofocus
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">New password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100" placeholder="At least 8 characters">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100">
                </div>
                <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-amber-400 px-5 py-3.5 font-bold text-slate-950 transition hover:bg-amber-300 focus:outline-none focus:ring-4 focus:ring-amber-200">Update password</button>
            </form>
        </div>
    </section>
</main>
@endsection
