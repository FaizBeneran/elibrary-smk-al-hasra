<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title>Pengaturan Perpustakaan - Library Al-Hasra</title>
    @include('components.theme-init')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/css/design-tokens.css', 'resources/js/theme.js'])
</head>
<body class="min-h-screen bg-[color:var(--color-page)] text-[color:var(--color-text)] antialiased" style="font-family:var(--font-family-sans); transition:var(--transition-colors)">
    <div class="min-h-screen lg:flex">
        <x-admin-sidebar />
        <div class="min-w-0 flex-1 lg:ml-64">
    <header class="border-b border-[color:var(--color-border)] bg-[color:var(--color-surface)]">
        <nav class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8" aria-label="Navigasi halaman">
            <div class="flex min-w-0 items-center gap-3">
                <x-back-button fallback="{{ route('admin.dashboard') }}" />
                <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold sm:text-base">Library <span class="text-[color:var(--color-primary)]">Al-Hasra</span></a>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('profile.edit') }}" class="rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)]" aria-label="Buka profil admin"><x-user-avatar :user="Auth::user()" size="h-9 w-9" text-size="text-xs" /></a>
                <x-theme-toggle />
            </div>
        </nav>
        <x-admin-sidebar mobile />
    </header>

    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-10">
        <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-[color:var(--color-text-muted)]" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[color:var(--color-primary)]">Dashboard</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page" class="text-[color:var(--color-text)]">Pengaturan</span>
        </nav>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Pengaturan perpustakaan</h1>
        <p class="mt-2 text-sm leading-6 text-[color:var(--color-text-muted)]">Atur batas pinjaman aktif per siswa dan durasi pengembalian default.</p>

        @if (session('success'))
            <div class="mt-6 rounded-[var(--radius-control)] border border-[color:var(--color-success)]/20 bg-[color:var(--color-success-surface)] px-4 py-3 text-sm font-medium text-[color:var(--color-success)]" role="status">{{ session('success') }}</div>
        @endif

        <section class="mt-6 rounded-[var(--radius-panel)] border border-[color:var(--color-border)] bg-[color:var(--color-surface)] p-5 shadow-[var(--shadow-card)] sm:p-6" aria-labelledby="loan-limit-heading">
            <h2 id="loan-limit-heading" class="text-base font-semibold">Batas pinjaman aktif</h2>
            <p class="mt-1 text-sm leading-6 text-[color:var(--color-text-muted)]">Pengajuan yang menunggu persetujuan dan buku yang sedang dipinjam sama-sama dihitung.</p>

            <form class="mt-5 space-y-4" method="POST" action="{{ route('admin.settings.update') }}">
                @csrf
                @method('PUT')
                <div>
                    <label for="max_active_loans_per_student" class="mb-2 block text-sm font-medium">Maksimal buku aktif per siswa</label>
                    <input id="max_active_loans_per_student" name="max_active_loans_per_student" type="number" min="1" max="255" required value="{{ old('max_active_loans_per_student', $settings->max_active_loans_per_student) }}" class="min-h-11 w-full max-w-xs rounded-[var(--radius-control)] border border-[color:var(--color-border)] bg-[color:var(--color-page)] px-3 text-sm text-[color:var(--color-text)] focus:border-[color:var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color:var(--color-primary)]/20" aria-describedby="loan-limit-help loan-limit-error">
                    <p id="loan-limit-help" class="mt-2 text-xs text-[color:var(--color-text-muted)]">Nilai awal: 3 buku. Pilih angka dari 1 sampai 255.</p>
                    <x-input-error :messages="$errors->get('max_active_loans_per_student')" id="loan-limit-error" class="mt-2 text-sm text-[color:var(--color-danger)]" />
                </div>
                <div>
                    <label for="default_loan_duration_days" class="mb-2 block text-sm font-medium">Durasi pengembalian default (hari)</label>
                    <input id="default_loan_duration_days" name="default_loan_duration_days" type="number" min="1" max="365" required value="{{ old('default_loan_duration_days', $settings->default_loan_duration_days) }}" class="min-h-11 w-full max-w-xs rounded-[var(--radius-control)] border border-[color:var(--color-border)] bg-[color:var(--color-page)] px-3 text-sm text-[color:var(--color-text)] focus:border-[color:var(--color-primary)] focus:outline-none focus:ring-2 focus:ring-[color:var(--color-primary)]/20" aria-describedby="loan-duration-help loan-duration-error">
                    <p id="loan-duration-help" class="mt-2 text-xs text-[color:var(--color-text-muted)]">Nilai awal: 7 hari. Menjadi tanggal jatuh tempo awal; tanggal masih bisa disesuaikan saat peminjaman.</p>
                    <x-input-error :messages="$errors->get('default_loan_duration_days')" id="loan-duration-error" class="mt-2 text-sm text-[color:var(--color-danger)]" />
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-control)] bg-[color:var(--color-primary)] px-4 text-sm font-semibold text-[color:var(--color-primary-contrast)] shadow-sm transition-colors hover:bg-[color:var(--color-primary-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)] focus-visible:ring-offset-2">Simpan pengaturan</button>
            </form>
        </section>
    </main>
        </div>
    </div>
</body>
</html>
