@props(['mobile' => false])

@php
    $items = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'patterns' => ['admin.dashboard'], 'icon' => 'dashboard'],
        ['label' => 'Manajemen Buku', 'route' => 'admin.buku.index', 'patterns' => ['admin.buku.*'], 'icon' => 'books'],
        ['label' => 'Peminjaman', 'route' => 'admin.peminjaman.index', 'patterns' => ['admin.peminjaman.*'], 'icon' => 'loans'],
        ['label' => 'Pengaturan', 'route' => 'admin.settings.edit', 'patterns' => ['admin.settings.*'], 'icon' => 'settings'],
        ['label' => 'Profil', 'route' => 'profile.edit', 'patterns' => ['profile.edit'], 'icon' => 'profile'],
    ];
@endphp

@if ($mobile)
    <details class="admin-mobile-navigation border-t border-[color:var(--color-border)] px-4 py-2 lg:hidden">
        <summary class="cursor-pointer list-none text-sm font-medium text-[color:var(--color-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)]">
            <span class="admin-mobile-navigation__closed">Buka navigasi</span>
            <span class="admin-mobile-navigation__open">Tutup navigasi</span>
        </summary>
        <nav class="grid gap-1 pb-2 pt-3 sm:grid-cols-2" aria-label="Navigasi mobile">
            @foreach ($items as $item)
                @php
                    $isActive = request()->routeIs(...$item['patterns']);
                @endphp
                <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif class="rounded-[var(--radius-control)] px-3 py-2.5 text-sm font-medium transition-colors {{ $isActive ? 'bg-[color:var(--color-primary)] text-[color:var(--color-primary-contrast)]' : 'text-[color:var(--color-text-muted)] hover:bg-[color:var(--color-surface-muted)] hover:text-[color:var(--color-text)]' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <form action="{{ route('logout') }}" method="POST" class="sm:col-span-2">
                @csrf
                <button type="submit" class="w-full rounded-[var(--radius-control)] px-3 py-2.5 text-left text-sm font-medium text-[color:var(--color-danger)] transition-colors hover:bg-[color:var(--color-danger-surface)]">Keluar</button>
            </form>
        </nav>
    </details>
@else
    <aside class="hidden w-64 shrink-0 border-r border-[color:var(--color-border)] bg-[color:var(--color-surface)] lg:fixed lg:inset-y-0 lg:flex lg:flex-col">
        <a href="{{ route('admin.dashboard') }}" class="flex h-20 shrink-0 items-center gap-3 border-b border-[color:var(--color-border)] px-6" aria-label="Library Al-Hasra, Dashboard Admin">
            <span class="flex h-10 w-10 items-center justify-center rounded-[var(--radius-card)] bg-[color:var(--color-primary)] text-sm font-bold text-white shadow-sm" aria-hidden="true">LH</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-bold tracking-tight">Library Al-Hasra</span>
                <span class="mt-0.5 block text-xs text-[color:var(--color-text-muted)]">Panel Perpustakaan</span>
            </span>
        </a>

        <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-6" aria-label="Navigasi utama">
            <p class="mb-3 px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[color:var(--color-text-muted)]">Menu utama</p>
            @foreach ($items as $item)
                @php
                    $isActive = request()->routeIs(...$item['patterns']);
                @endphp
                @if ($item['icon'] === 'profile')
                    <p class="mb-3 mt-8 px-3 text-[11px] font-semibold uppercase tracking-[0.14em] text-[color:var(--color-text-muted)]">Akun</p>
                @endif
                <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif class="flex items-center gap-3 rounded-[var(--radius-control)] px-3 py-2.5 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)] {{ $isActive ? 'bg-[color:var(--color-info-surface)] font-semibold text-[color:var(--color-primary)] hover:bg-[color:var(--color-surface-muted)]' : 'font-medium text-[color:var(--color-text-muted)] hover:bg-[color:var(--color-surface-muted)] hover:text-[color:var(--color-text)]' }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        @switch ($item['icon'])
                            @case('dashboard')
                                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>
                                @break
                            @case('books')
                                <path d="M5 4.5A2.5 2.5 0 0 1 7.5 2H20v18H7.5A2.5 2.5 0 0 0 5 22.5z"/><path d="M5 4.5v18M8.5 6H16m-7.5 4H16"/>
                                @break
                            @case('loans')
                                <path d="M7 3.5h10a2 2 0 0 1 2 2v15l-7-3-7 3v-15a2 2 0 0 1 2-2Z"/><path d="M9 8h6m-6 4h6"/>
                                @break
                            @case('settings')
                                <circle cx="12" cy="12" r="3"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42m0-14.14-1.42 1.42M6.35 17.65l-1.42 1.42"/>
                                @break
                            @case('profile')
                                <circle cx="12" cy="8" r="3.5"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>
                                @break
                        @endswitch
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-[color:var(--color-border)] p-4">
            <div class="mb-3 flex items-center gap-3 rounded-[var(--radius-card)] bg-[color:var(--color-surface-muted)] p-3">
                <x-user-avatar :user="Auth::user()" size="h-9 w-9" text-size="text-xs" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold">{{ Auth::user()->name }}</span>
                    <span class="block text-xs text-[color:var(--color-text-muted)]">Administrator</span>
                </span>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-[var(--radius-control)] px-3 py-2.5 text-sm font-medium text-[color:var(--color-danger)] transition-colors hover:bg-[color:var(--color-danger-surface)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-danger)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3.5M12 3.5h5a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2h-5"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>
@endif
