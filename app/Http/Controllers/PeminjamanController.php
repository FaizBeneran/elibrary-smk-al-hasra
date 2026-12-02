<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Peminjaman;
use App\Models\Buku;
use App\Models\User;
use App\Services\LibraryLoanPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PeminjamanController extends Controller
{
    public function store(Request $request, LibraryLoanPolicy $loanPolicy)
    {
        $validated = $request->validate([
            'buku_id' => 'required|exists:bukus,id',
            'tanggal_kembali' => 'required|date|after_or_equal:today',
        ]);

        return DB::transaction(function () use ($validated, $loanPolicy) {
            $siswa = User::query()
                ->whereKey(Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($loanPolicy->hasActiveLoanForBook($siswa, (int) $validated['buku_id'])) {
                return back()->with('error', 'Kamu sudah memiliki pengajuan atau pinjaman aktif untuk buku ini.');
            }

            $maxActiveLoans = $loanPolicy->maxActiveLoans();

            if ($loanPolicy->activeLoanCount($siswa) >= $maxActiveLoans) {
                return back()->with('error', "Batas pinjaman aktif kamu adalah {$maxActiveLoans} buku. Tunggu pengajuan diproses atau buku dikembalikan sebelum mengajukan lagi.");
            }

            $buku = Buku::query()
                ->whereKey($validated['buku_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($buku->stok < 1) {
                return back()->with('error', 'Maaf, stok buku sedang habis!');
            }

            Peminjaman::create([
                'user_id' => $siswa->id,
                'buku_id' => $buku->id,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali' => $validated['tanggal_kembali'],
                'status' => 'pending',
            ]);

            return back()->with('success', 'Pengajuan peminjaman berhasil dikirim! Menunggu persetujuan admin.');
        });
    }

    public function riwayat()
    {
        $peminjamans = Peminjaman::with('buku')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('siswa.riwayat-peminjaman', compact('peminjamans'));
    }

    public function kembalikan(string $id)
    {
        return DB::transaction(function () use ($id) {
            $peminjaman = Peminjaman::where('id', $id)
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status !== 'dipinjam') {
                return back()->with('error', 'Buku ini tidak sedang dipinjam.');
            }

            $buku = Buku::withTrashed()
                ->where('id', $peminjaman->buku_id)
                ->lockForUpdate()
                ->firstOrFail();

            $buku->increment('stok');

            $peminjaman->update([
                'status' => 'dikembalikan',
                'tanggal_pengembalian_aktual' => now()->toDateString(),
            ]);

            return back()->with('success', 'Buku berhasil dikembalikan. Terima kasih!');
        });
    }
}
