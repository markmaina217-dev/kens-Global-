@extends('layouts.app')

@section('title', 'Sign in | KensGlobal Workforce')

@section('content')
<main class="flex min-h-screen items-center justify-center px-4 py-12 sm:px-6">
    <section class="w-full max-w-md">
        <a href="{{ route('login') }}" class="mb-8 flex items-center justify-center gap-3" aria-label="KensGlobal Workforce sign in">
            <span class="grid size-12 place-items-center rounded-2xl bg-slate-950 text-xl font-black text-amber-400">K</span>
            <span class="text-left text-lg font-extrabold leading-tight text-slate-950">KensGlobal<br><span class="text-xs font-semibold tracking-[0.2em] text-slate-500">WORKFORCE</span></span>
        </a>

        <div class="rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5 sm:p-9">
            <div class="mb-7">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-600">Welcome back</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">{{ ($adminLogin ?? false) ? 'Admin sign in' : 'Sign in to your account' }}</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ ($adminLogin ?? false) ? 'Access the KensGlobal administration workspace.' : 'Access your opportunities, recruitment workspace, and support.' }}</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">We could not sign you in.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-amber-500 focus:ring-4 focus:ring-amber-100 @error('email') border-rose-400 @enderror"
                        placeholder="you@example.com" aria-describedby="email-error">
                    @error('email')<p id="email-error" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                        class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-100 @error('password') border-rose-400 @enderror"
                        placeholder="Enter your password">
                    @error('password')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="-mt-2 text-right">
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-slate-700 underline decoration-amber-400 underline-offset-4 hover:text-amber-700">Forgot password?</a>
                </div>

                <label class="flex items-center gap-3 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                    Remember me
                </label>

                <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-amber-400 px-5 py-3.5 font-bold text-slate-950 shadow-sm transition hover:bg-amber-300 focus:outline-none focus:ring-4 focus:ring-amber-200">
                    Sign in <span aria-hidden="true" class="ml-2">→</span>
                </button>
            </form>

            <p class="mt-7 text-center text-sm text-slate-600">New to KensGlobal? <a href="{{ route('register') }}" class="font-bold text-slate-950 underline decoration-amber-400 decoration-2 underline-offset-4 hover:text-amber-700">Create an account</a></p>
            @if (! ($adminLogin ?? false))
                <p class="mt-3 text-center text-sm text-slate-600">Administrator? <a href="{{ route('admin.login') }}" class="font-bold text-slate-950 underline decoration-amber-400 underline-offset-4 hover:text-amber-700">Admin sign in</a></p>
            @endif
        </div>
        <p class="mt-6 text-center text-xs text-slate-500">Ethical recruitment. Accountable deployment. Ongoing support.</p>
    </section>
</main>
@endsection
