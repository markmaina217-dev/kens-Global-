@extends('layouts.app')

@section('title', 'Admin dashboard | Kens Global Workforce')

@section('content')
<div class="min-h-screen bg-slate-50">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-slate-950 text-lg font-black text-amber-400">K</span>
                <span class="font-extrabold text-slate-950">Kens Global <span class="hidden font-medium text-slate-500 sm:inline">/ Administration</span></span>
            </a>
            <div class="flex items-center gap-3 sm:gap-5">
                <span class="hidden text-sm text-slate-600 sm:block">{{ auth()->user()->name }}</span>
                <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-bold uppercase tracking-wide text-white">Admin</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-500 hover:text-slate-950">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-700">Administration</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">User overview</h1>
                <p class="mt-2 text-sm text-slate-600">Review accounts registered in the workforce portal.</p>
            </div>
        </div>

        <section class="mb-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4" aria-label="Dashboard statistics">
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm font-semibold text-slate-600">Total users</p>
                <p class="mt-3 text-4xl font-black tracking-tight text-slate-950">{{ number_format($totalUsers) }}</p>
                <p class="mt-2 text-xs text-slate-500">All registered accounts</p>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="font-extrabold text-slate-950">Registered users</h2>
                    <p class="mt-1 text-sm text-slate-500">Names, email addresses, and assigned roles.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">{{ $users->total() }} accounts</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 sm:px-6">Name</th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 sm:px-6">Email</th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 sm:px-6">Role</th>
                            <th scope="col" class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 sm:px-6">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($users as $user)
                            <tr class="hover:bg-slate-50/80">
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900 sm:px-6">{{ $user->name }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 sm:px-6">{{ $user->email }}</td>
                                <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-bold capitalize {{ $user->isAdmin() ? 'bg-slate-900 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $user->role }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 sm:px-6">{{ $user->created_at?->format('M j, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-slate-500">No user accounts have been registered.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">{{ $users->links() }}</div>
            @endif
        </section>
    </main>
</div>
@endsection
