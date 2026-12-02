<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Buku;
use App\Services\LibraryLoanPolicy;

class BukuController extends Controller
{
    // Menampilkan daftar buku ke halaman web
    public function index(LibraryLoanPolicy $loanPolicy)
    {
        $bukus = Buku::all(); // Mengambil semua data buku
        $defaultLoanDurationDays = $loanPolicy->defaultLoanDurationDays();
        $defaultReturnDate = now()->addDays($defaultLoanDurationDays)->toDateString();

        return view('buku.index', compact('bukus', 'defaultLoanDurationDays', 'defaultReturnDate'));
    }
}
