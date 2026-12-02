<form action="{{ route('peminjaman.kembalikan', $peminjaman->id) }}" method="POST" onsubmit="return confirm('Yakin sudah mengembalikan buku ini ke perpustakaan?')">
    @csrf
    @method('PATCH')
    <button type="submit" class="inline-flex min-h-9 items-center rounded-[var(--radius-control)] border border-[color:var(--color-info)]/30 px-3 text-xs font-semibold text-[color:var(--color-info)] transition-colors hover:bg-[color:var(--color-info-surface)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--color-info)]">Kembalikan Buku</button>
</form>