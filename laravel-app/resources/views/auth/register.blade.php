@extends('layouts.app')

@section('title', 'Create an account | Kens Global Workforce')

@section('content')
<main class="flex min-h-screen items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md">
        <a href="{{ route('login') }}" class="mb-8 flex items-center justify-center gap-3" aria-label="Kens Global Workforce registration">
            <span class="grid size-12 place-items-center rounded-2xl bg-slate-950 text-xl font-black text-amber-400">K</span>
            <span class="text-left text-lg font-extrabold leading-tight text-slate-950">Kens Global<br><span class="text-xs font-semibold tracking-[0.2em] text-slate-500">WORKFORCE</span></span>
        </a>

        <div class="rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 sm:p-9">
            <div class="mb-7">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-600">Get started</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">Create your account</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Register to explore opportunities and manage your profile.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Please review the details below.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100 @error('name') border-rose-400 @enderror" placeholder="Your name">
                    @error('name')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100 @error('email') border-rose-400 @enderror" placeholder="you@example.com">
                    @error('email')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="role" class="mb-2 block text-sm font-semibold text-slate-700">I am registering as</label>
                    <select id="role" name="role" required class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100 @error('role') border-rose-400 @enderror">
                        <option value="candidate" @selected(old('role', request('role', 'candidate')) === 'candidate')>Candidate</option>
                        <option value="employer" @selected(old('role', request('role')) === 'employer')>Employer</option>
                    </select>
                    @error('role')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100 @error('password') border-rose-400 @enderror" placeholder="At least 8 characters">
                    @error('password')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100" placeholder="Enter your password again">
                </div>
                <button type="submit" class="mt-2 flex w-full items-center justify-center rounded-xl bg-amber-400 px-5 py-3.5 font-bold text-slate-950 shadow-sm transition hover:bg-amber-300 focus:outline-none focus:ring-4 focus:ring-amber-200">
                    Create account <span aria-hidden="true" class="ml-2">→</span>
                </button>
            </form>

            <p class="mt-7 text-center text-sm text-slate-600">Already registered? <a href="{{ route('login') }}" class="font-bold text-slate-950 underline decoration-amber-400 decoration-2 underline-offset-4 hover:text-amber-700">Sign in</a></p>
        </div>
    </section>
</main>
@endsection
