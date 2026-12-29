@extends('layouts.app')

@section('title', 'Employer dashboard | Kens Global Workforce')

@section('content')
<div class="min-h-screen bg-slate-50">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('employer.dashboard') }}" class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-slate-950 text-lg font-black text-amber-400">K</span>
                <span class="font-extrabold text-slate-950">Kens Global <span class="hidden font-medium text-slate-500 sm:inline">/ Employer workspace</span></span>
            </a>
            <div class="flex items-center gap-3 sm:gap-5">
                <span class="hidden text-sm text-slate-600 sm:block">{{ auth()->user()->name }}</span>
                <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-bold uppercase tracking-wide text-white">Employer</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-500 hover:text-slate-950">Log out</button></form>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <section class="overflow-hidden rounded-3xl bg-slate-950 px-6 py-8 text-white sm:px-10 sm:py-11">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-400">Employer workspace</p>
            <h1 class="mt-3 max-w-2xl text-3xl font-black tracking-tight sm:text-4xl">Welcome, {{ auth()->user()->name }}.</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-300 sm:text-base">Start a hiring request and connect with skilled professionals through a clear, supported recruitment process.</p>
            <a href="{{ url('/index.html#hire') }}" class="mt-6 inline-flex items-center rounded-xl bg-amber-400 px-5 py-3 font-bold text-slate-950 transition hover:bg-amber-300">Start a hiring request <span aria-hidden="true" class="ml-2">&rarr;</span></a>
        </section>
        <section class="mt-8 grid gap-5 md:grid-cols-3" aria-label="Employer workspace">
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><span class="grid size-11 place-items-center rounded-xl bg-amber-100 text-sm font-black text-amber-800">01</span><h2 class="mt-5 text-lg font-extrabold">Share your requirements</h2><p class="mt-2 text-sm leading-6 text-slate-600">Tell us about the role, skills, destination, team size, and target start date.</p></article>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><span class="grid size-11 place-items-center rounded-xl bg-sky-100 text-sm font-black text-sky-800">02</span><h2 class="mt-5 text-lg font-extrabold">Review suitable talent</h2><p class="mt-2 text-sm leading-6 text-slate-600">Assess verified experience and practical skills for your hiring needs.</p></article>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><span class="grid size-11 place-items-center rounded-xl bg-emerald-100 text-sm font-black text-emerald-800">03</span><h2 class="mt-5 text-lg font-extrabold">Get recruitment support</h2><p class="mt-2 text-sm leading-6 text-slate-600">Coordinate the next steps with recruitment and deployment support.</p></article>
        </section>
    </main>
</div>
@endsection
