<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.favicon')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title>Dashboard Siswa - Perpustakaan Al-Hasra</title>
    @include('components.theme-init')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/css/design-tokens.css', 'resources/js/theme.js'])
</head>
<body class="bg-[color:var(--color-page)] text-[color:var(--color-text)] min-h-screen antialiased" style="font-family: var(--font-family-sans); transition: var(--transition-colors)">

    <nav class="bg-[color:var(--color-surface)] shadow-[var(--shadow-card)] border-b border-[color:var(--color-border)] text-[color:var(--color-text)] px-4 sm:px-8 py-4 flex justify-between items-center gap-3 transition-colors">
        <div class="flex min-w-0 items-center gap-3">
            <x-back-button fallback="{{ route('siswa.dashboard') }}" />
            <h1 class="truncate text-base sm:text-xl font-bold text-[color:var(--color-primary)]">
        <span class="sm:hidden">Al-Hasra</span>
        <span class="hidden sm:inline">Perpustakaan Al-Hasra</span>
        </h1>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-4">
    <a href="{{ route('profile.edit') }}" class="flex min-h-10 items-center gap-2 rounded-[var(--radius-control)] text-[color:var(--color-text-muted)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)]" aria-label="Buka profil siswa">
        <x-user-avatar :user="Auth::user()" size="h-9 w-9" text-size="text-xs" />
        <span class="hidden sm:inline">Halo, {{ Auth::user()->name }}</span>
    </a>

            @include('components.theme-toggle')

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="bg-[color:var(--color-danger-surface)] text-[color:var(--color-danger)] px-4 py-2 rounded-[var(--radius-control)] hover:opacity-80 transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-danger)]">
                    Logout
                </button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-6 py-10">

        <h2 class="text-3xl font-bold text-[color:var(--color-text)]">
            Dashboard Siswa
        </h2>

        <p class="text-[color:var(--color-text-muted)] mt-2 mb-8">
            Selamat datang di dashboard Perpustakaan Al-Hasra.
        </p>

        @if ($terlambat > 0)
            <div class="mb-6 flex flex-col gap-3 rounded-[var(--radius-card)] border border-[color:var(--color-danger)]/25 bg-[color:var(--color-danger-surface)] px-4 py-4 sm:flex-row sm:items-center sm:justify-between" role="status">
                <p class="text-sm font-medium text-[color:var(--color-danger)]"><span class="font-bold">Terlambat:</span> {{ $terlambat }} buku perlu segera dikembalikan.</p>
                <a href="{{ route('peminjaman.riwayat') }}" class="inline-flex min-h-10 items-center justify-center rounded-[var(--radius-control)] border border-[color:var(--color-danger)]/30 px-3 text-sm font-semibold text-[color:var(--color-danger)] hover:bg-[color:var(--color-surface)]">Lihat riwayat</a>
            </div>
        @endif

        <div class="grid grid-cols-3 gap-2 sm:gap-6">

            <div class="min-w-0 bg-[color:var(--color-surface)] text-[color:var(--color-text)] border border-[color:var(--color-border)] p-3 sm:p-6 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] transition-colors">
                <p class="text-xs leading-4 text-[color:var(--color-text-muted)] sm:text-base sm:leading-normal">Menunggu Persetujuan</p>
                <h3 class="text-2xl font-bold text-[color:var(--color-warning)] mt-2 sm:mt-3 sm:text-4xl">
                    {{ $menunggu }}
                </h3>
            </div>

            <div class="min-w-0 bg-[color:var(--color-surface)] text-[color:var(--color-text)] border border-[color:var(--color-border)] p-3 sm:p-6 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] transition-colors">
                <p class="text-xs leading-4 text-[color:var(--color-text-muted)] sm:text-base sm:leading-normal">Sedang Dipinjam</p>
                <h3 class="text-2xl font-bold text-[color:var(--color-info)] mt-2 sm:mt-3 sm:text-4xl">
                    {{ $sedangDipinjam }}
                </h3>
            </div>

            <div class="min-w-0 bg-[color:var(--color-surface)] text-[color:var(--color-text)] border border-[color:var(--color-border)] p-3 sm:p-6 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] transition-colors">
                <p class="text-xs leading-4 text-[color:var(--color-text-muted)] sm:text-base sm:leading-normal">Sudah Dikembalikan</p>
                <h3 class="text-2xl font-bold text-[color:var(--color-success)] mt-2 sm:mt-3 sm:text-4xl">
                    {{ $sudahDikembalikan }}
                </h3>
            </div>

        </div>

        <section class="mt-8 rounded-[var(--radius-card)] border border-[color:var(--color-border)] bg-[color:var(--color-surface)] p-4 shadow-[var(--shadow-card)] sm:p-6" aria-labelledby="active-loans-heading">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 id="active-loans-heading" class="text-xl font-bold">Buku yang sedang dipinjam</h3>
                    <p class="mt-1 text-sm text-[color:var(--color-text-muted)]">Kembalikan buku dari sini setelah menyerahkannya ke perpustakaan.</p>
                </div>
                <a href="{{ route('peminjaman.riwayat') }}" class="mt-2 text-sm font-semibold text-[color:var(--color-primary)] hover:underline sm:mt-0">Lihat riwayat</a>
            </div>

            @if ($pinjamanAktif->isEmpty())
                <p class="mt-5 rounded-[var(--radius-control)] bg-[color:var(--color-surface-muted)] px-4 py-3 text-sm text-[color:var(--color-text-muted)]">Belum ada buku yang sedang dipinjam.</p>
            @else
                <ul class="mt-5 divide-y divide-[color:var(--color-border)]">
                    @foreach ($pinjamanAktif as $peminjaman)
                        <li class="flex flex-col gap-4 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $peminjaman->buku?->judul ?? 'Buku telah diarsipkan' }}</p>
                                <p class="mt-1 text-sm text-[color:var(--color-text-muted)]">Batas pengembalian: {{ \Illuminate\Support\Carbon::parse($peminjaman->tanggal_kembali)->format('d M Y') }}</p>
                            </div>
                            @include('siswa.partials.tombol-kembalikan', ['peminjaman' => $peminjaman])
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">

            <a href="{{ route('buku.index') }}"
               class="bg-[color:var(--color-primary)] text-[color:var(--color-primary-contrast)] p-6 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] hover:bg-[color:var(--color-primary-hover)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)] focus-visible:ring-offset-2">
                <h3 class="text-xl font-bold">Lihat Katalog Buku</h3>
                <p class="mt-2 text-indigo-100">
                    Cari dan ajukan peminjaman buku.
                </p>
            </a>

            <a href="{{ route('peminjaman.riwayat') }}"
               class="bg-[color:var(--color-surface)] text-[color:var(--color-text)] border border-[color:var(--color-border)] p-6 rounded-[var(--radius-card)] shadow-[var(--shadow-card)] hover:bg-[color:var(--color-surface-muted)] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-primary)] focus-visible:ring-offset-2">
                <h3 class="text-xl font-bold">Riwayat Peminjaman</h3>
                <p class="mt-2 text-[color:var(--color-text-muted)]">
                    Lihat status dan riwayat peminjamanmu.
                </p>
            </a>

        </div>

    </main>

</body>
</html>
