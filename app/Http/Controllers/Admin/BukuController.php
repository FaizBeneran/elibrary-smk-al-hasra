<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BukuController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $bukus = Buku::withCount([
            'peminjamans as pinjaman_aktif_count' => fn ($query) => $query->whereIn('status', ['pending', 'dipinjam']),
            'peminjamans as pinjaman_dipinjam_count' => fn ($query) => $query->where('status', 'dipinjam'),
        ])->latest()->get();
        return view('admin.buku.index', compact('bukus'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.buku.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'penerbit' => 'nullable|string|max:255',
            'tahun_terbit' => 'nullable|integer|min:1000|max:9999',
            'stok' => 'required|integer|min:0',
            'cover' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $coverPath = null;

        if ($request->hasFile('cover')) {
            $coverPath = $request->file('cover')->store('covers', 'public');

            if (! $coverPath) {
                return back()->withInput()->with('error', 'Gambar buku gagal disimpan. Silakan coba lagi.');
            }

            $validated['cover'] = $coverPath;
        }

        try {
            Buku::create($validated);
        } catch (Throwable $exception) {
            if ($coverPath) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        return redirect()->route('admin.buku.index')->with('success', 'Buku berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $buku = Buku::findOrFail($id);
        return view('admin.buku.edit', compact('buku'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'penerbit' => 'nullable|string|max:255',
            'tahun_terbit' => 'nullable|integer|min:1000|max:9999',
            'stok' => 'required|integer|min:0',
            'stok_saat_dimuat' => 'required|integer|min:0',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $stokSaatDimuat = (int) $validated['stok_saat_dimuat'];
        unset($validated['stok_saat_dimuat']);
        $uploadedCover = $request->file('cover');
        $newCoverPath = null;

        try {
            $result = DB::transaction(function () use ($validated, $id, $stokSaatDimuat, $uploadedCover, &$newCoverPath) {
                $buku = Buku::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $buku->stok !== $stokSaatDimuat) {
                    return ['status' => 'stock_conflict', 'buku' => $buku];
                }

                $coverLama = $buku->cover;

                if ($uploadedCover) {
                    $newCoverPath = $uploadedCover->store('covers', 'public');

                    if (! $newCoverPath) {
                        return ['status' => 'storage_failed', 'buku' => $buku];
                    }

                    $validated['cover'] = $newCoverPath;
                }

                $buku->update($validated);

                return ['status' => 'updated', 'buku' => $buku, 'cover_lama' => $coverLama];
            });
        } catch (Throwable $exception) {
            if ($newCoverPath) {
                Storage::disk('public')->delete($newCoverPath);
            }

            throw $exception;
        }

        if ($result['status'] === 'stock_conflict') {
            if ($newCoverPath) {
                Storage::disk('public')->delete($newCoverPath);
            }

            return redirect()
                ->route('admin.buku.edit', $result['buku']->id)
                ->with('error', 'Stok tersedia berubah sejak form dibuka. Periksa stok terbaru sebelum menyimpan kembali.');
        }

        if ($result['status'] === 'storage_failed') {
            return back()->withInput()->with('error', 'Gambar buku gagal disimpan. Silakan coba lagi.');
        }

        if ($newCoverPath && $result['cover_lama']) {
            Storage::disk('public')->delete($result['cover_lama']);
        }

        return redirect()->route('admin.buku.index')->with('success', 'Buku berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $buku = Buku::findOrFail($id);

        // Cegah penghapusan jika masih ada peminjaman aktif.
        $masihDipinjam = $buku->peminjamans()
            ->whereIn('status', ['pending', 'dipinjam'])
            ->exists();

        if ($masihDipinjam) {
            return back()->with(
                'error',
                'Buku tidak dapat dihapus karena masih memiliki pengajuan atau peminjaman aktif.'
            );
        }

        $buku->delete();

        return redirect()->route('admin.buku.index')->with('success', 'Buku berhasil dihapus.');
    }
}

 

