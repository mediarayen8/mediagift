<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction; // Sesuaikan dengan nama model transaksi Anda jika ada
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    // Menampilkan daftar transaksi/pesanan operasional
    public function index()
    {
        // Jika Anda menggunakan model transaksi, ganti dengan Transaction::with('user')->latest()->get();
        // Untuk saat ini kita gunakan array kosong agar view fallback ke data contoh jika tabel belum ada
        $transactions = []; 

        return view('admin.transactions.index', compact('transactions'));
    }
}
