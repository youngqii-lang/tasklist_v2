@php
    $account = auth()->user()->loadMissing(['role', 'division']);
    $appName = config('app.name');
@endphp

<aside
    id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-burgundy-900 text-burgundy-50 shadow-2xl shadow-black/30 transition-transform duration-200 lg:translate-x-0 lg:shadow-none"
>
    <div class="flex items-center gap-3 px-6 pt-7 pb-6">
        <img
            src="{{ asset('images/logo.png') }}"
            alt="Logo {{ $appName }}"
            width="48"
            height="48"
            class="size-12 shrink-0 rounded-xl bg-[#f7f7f7] object-contain p-0.5 shadow-lg shadow-black/25 ring-1 ring-white/15"
        >
        <div class="min-w-0">
            <p class="truncate text-lg leading-tight font-bold text-white">{{ $appName }}</p>
            <p class="mt-0.5 text-[11px] font-medium tracking-wider text-burgundy-300 uppercase">Task Management</p>
        </div>
    </div>

    <nav class="flex flex-1 flex-col gap-6 overflow-y-auto px-4 py-2">
        <div>
            <p class="mb-2 px-3 text-xs font-medium text-burgundy-300">Utama</p>
            @can('viewAny', App\Models\Task::class)
                <x-sidebar-link :href="route('tasks.index')" :active="request()->routeIs('tasks.*')">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0">
                        <path d="M9 11l3 3 8-8" />
                        <path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                    </svg>
                    Tasklist
                </x-sidebar-link>
            @endcan
            <x-sidebar-link :href="route('chats.index')" :active="request()->routeIs('chats.*')" class="mt-1">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
                <span class="flex-1">Chat</span>
                <span
                    x-data="chatBadge(@js(route('api.chats.unread')))"
                    x-show="total > 0"
                    x-cloak
                    class="flex min-w-5 items-center justify-center rounded-full bg-white px-1.5 text-[11px] font-bold text-burgundy-700"
                    x-text="total > 99 ? '99+' : total"
                    :aria-label="total + ' pesan belum dibaca'"
                ></span>
            </x-sidebar-link>
        </div>

        <div>
            <p class="mb-2 px-3 text-xs font-medium text-burgundy-300">Sistem</p>
            <x-sidebar-link :href="route('accounts.index')" :active="request()->routeIs(['accounts.*', 'divisions.*'])" class="mb-1">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                Organization Management
            </x-sidebar-link>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-burgundy-100 transition hover:bg-burgundy-800 hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <path d="m16 17 5-5-5-5" />
                        <path d="M21 12H9" />
                    </svg>
                    Logout
                </button>
            </form>
        </div>
    </nav>

    <div class="border-t border-burgundy-800 p-4">
        <div class="rounded-xl bg-burgundy-800/50 p-4 ring-1 ring-burgundy-700">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs text-burgundy-300">Akun Aktif</p>
                <span class="rounded-md bg-[#0c5963] px-2 py-0.5 text-xs font-medium text-white ring-1 ring-white/15">
                    {{ $account->role->name }}
                </span>
            </div>
            <p class="mt-2 truncate font-semibold text-white">{{ $account->fullname }}</p>
            <p class="truncate text-xs text-burgundy-300">{{ '@'.$account->username }}</p>
            <p class="mt-3 truncate text-sm font-medium text-burgundy-200">
                {{ $account->division?->name ?? 'Tanpa Divisi' }}
            </p>
        </div>
    </div>
</aside>

<div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-burgundy-900/50 backdrop-blur-sm lg:hidden"></div>
