<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function testAdmin()
    {
        $admin = Admin::all();
        
        return response()->json([
            'success' => true,
            'message' => 'Data Admin dari Database',
            'count' => $admin->count(),
            'data' => $admin
        ]);
    }

    public function testKategori()
    {
        $kategori = Kategori::all();
        
        return response()->json([
            'success' => true,
            'message' => 'Data Kategori dari Database',
            'count' => $kategori->count(),
            'data' => $kategori
        ]);
    }

    public function testProduk()
    {
        $produk = Produk::with('kategori')->get();
        
        return response()->json([
            'success' => true,
            'message' => 'Data Produk dari Database',
            'count' => $produk->count(),
            'data' => $produk
        ]);
    }

    public function testTransaksi()
    {
        $transaksi = Transaksi::with(['admin', 'produk'])->get();
        
        return response()->json([
            'success' => true,
            'message' => 'Data Transaksi dari Database',
            'count' => $transaksi->count(),
            'data' => $transaksi
        ]);
    }

    public function testAllData()
    {
        $admin = Admin::all();
        $kategori = Kategori::all();
        $produk = Produk::with('kategori')->get();
        $transaksi = Transaksi::with(['admin', 'produk'])->get();

        return response()->json([
            'success' => true,
            'message' => 'Semua Data dari Database',
            'summary' => [
                'total_admin' => $admin->count(),
                'total_kategori' => $kategori->count(),
                'total_produk' => $produk->count(),
                'total_transaksi' => $transaksi->count()
            ],
            'data' => [
                'admin' => $admin,
                'kategori' => $kategori,
                'produk' => $produk,
                'transaksi' => $transaksi
            ]
        ]);
    }

    public function testConnection()
    {
        try {
            DB::connection()->getPdo();
            return response()->json([
                'success' => true,
                'message' => 'Koneksi database berhasil',
                'database' => DB::connection()->getDatabaseName()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Koneksi database gagal: ' . $e->getMessage()
            ], 500);
        }
    }
}