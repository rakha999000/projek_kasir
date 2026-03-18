<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ProdukController extends Controller
{
    public function index()
    {
        try {
            $produk = Produk::with('kategori')->get();
            
            return response()->json([
                'success' => true,
                'data' => $produk
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat produk: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('Store Product Request:', $request->all());

            $validator = Validator::make($request->all(), [
                'nama_produk' => 'required|string|max:255|unique:produk,nama_produk',
                'stok' => 'required|integer|min:0',
                'modal' => 'required|string',
                'harga_jual' => 'required|string',
                'fid_kategori' => 'required|exists:kategori,id',
                'gambar' => 'nullable|string',
                'deskripsi' => 'nullable|string|max:255',
                'ketersediaan' => 'required|in:tersedia,tidak_tersedia',
                'estimasi' => 'required|in:langsung_ambil,7_hari_kerja'
            ], [
                'nama_produk.required' => 'Nama produk wajib diisi',
                'nama_produk.unique' => 'Nama produk sudah ada',
                'stok.required' => 'Stok wajib diisi',
                'stok.min' => 'Stok tidak boleh negatif',
                'modal.required' => 'Modal wajib diisi',
                'harga_jual.required' => 'Harga jual wajib diisi',
                'fid_kategori.required' => 'Kategori wajib dipilih',
                'fid_kategori.exists' => 'Kategori tidak valid',
                'ketersediaan.in' => 'Status ketersediaan tidak valid'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Cek apakah produk dengan nama yang sama sudah ada
            $existingProduct = Produk::where('nama_produk', $request->nama_produk)->first();
            if ($existingProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nama produk sudah ada',
                    'errors' => ['nama_produk' => ['Nama produk sudah ada']]
                ], 422);
            }

            // Hitung keuntungan
            $modal = (float) $request->modal;
            $harga_jual = (float) $request->harga_jual;
            $keuntungan = $harga_jual - $modal;

            // Tentukan estimasi berdasarkan ketersediaan
            $estimasi = $request->estimasi;
            if ($request->ketersediaan === 'tidak_tersedia') {
                $estimasi = '7_hari_kerja'; // Pre-order otomatis 7 hari kerja
            }

            $data = [
                'nama_produk' => $request->nama_produk,
                'stok' => $request->stok,
                'modal' => $request->modal,
                'harga_jual' => $request->harga_jual,
                'keuntungan' => $keuntungan,
                'fid_kategori' => $request->fid_kategori,
                'gambar' => $request->gambar,
                'deskripsi' => $request->deskripsi,
                'ketersediaan' => $request->ketersediaan,
                'estimasi' => $estimasi
            ];

            $produk = Produk::create($data);

            DB::commit();
            Log::info('Product created:', ['id' => $produk->id_produk]);

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil ditambahkan',
                'data' => $produk->load('kategori')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error storing product:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menambah produk: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $produk = Produk::find($id);
            
            if (!$produk) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk tidak ditemukan'
                ], 404);
            }

            Log::info('Update Product Request:', ['id' => $id, 'data' => $request->all()]);

            $validator = Validator::make($request->all(), [
                'nama_produk' => 'required|string|max:255|unique:produk,nama_produk,' . $id . ',id_produk',
                'stok' => 'required|integer|min:0',
                'modal' => 'required|string',
                'harga_jual' => 'required|string',
                'fid_kategori' => 'required|exists:kategori,id',
                'gambar' => 'nullable|string',
                'deskripsi' => 'nullable|string|max:255',
                'ketersediaan' => 'required|in:tersedia,tidak_tersedia',
                'estimasi' => 'required|in:langsung_ambil,7_hari_kerja'
            ], [
                'nama_produk.unique' => 'Nama produk sudah ada',
                'ketersediaan.in' => 'Status ketersediaan tidak valid'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Cek duplikat nama untuk produk lain (kecuali produk ini)
            $existingProduct = Produk::where('nama_produk', $request->nama_produk)
                ->where('id_produk', '!=', $id)
                ->first();
                
            if ($existingProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nama produk sudah ada',
                    'errors' => ['nama_produk' => ['Nama produk sudah ada']]
                ], 422);
            }

            // Hitung keuntungan
            $modal = (float) $request->modal;
            $harga_jual = (float) $request->harga_jual;
            $keuntungan = $harga_jual - $modal;

            // Tentukan estimasi berdasarkan ketersediaan
            $estimasi = $request->estimasi;
            if ($request->ketersediaan === 'tidak_tersedia') {
                $estimasi = '7_hari_kerja'; // Pre-order otomatis 7 hari kerja
            }

            $data = [
                'nama_produk' => $request->nama_produk,
                'stok' => $request->stok,
                'modal' => $request->modal,
                'harga_jual' => $request->harga_jual,
                'keuntungan' => $keuntungan,
                'fid_kategori' => $request->fid_kategori,
                'deskripsi' => $request->deskripsi,
                'ketersediaan' => $request->ketersediaan,
                'estimasi' => $estimasi
            ];

            // Handle gambar
            if ($request->has('gambar')) {
                if ($request->gambar === '' || $request->gambar === 'null') {
                    $data['gambar'] = null;
                } else {
                    $data['gambar'] = $request->gambar;
                }
            }

            $produk->update($data);

            DB::commit();
            Log::info('Product updated:', ['id' => $produk->id_produk]);

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil diperbarui',
                'data' => $produk->load('kategori')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating product:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui produk: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * HARD DELETE - HAPUS PERMANEN MESKIPUN ADA TRANSAKSI
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            Log::info('🗑️ DELETE PRODUCT REQUEST', ['product_id' => $id]);

            $produk = Produk::find($id);
            
            if (!$produk) {
                Log::warning('❌ PRODUCT NOT FOUND', ['product_id' => $id]);
                return response()->json([
                    'success' => false,
                    'message' => 'Produk tidak ditemukan'
                ], 404);
            }

            Log::info("🔍 PRODUCT FOUND", [
                'id' => $produk->id_produk,
                'nama' => $produk->nama_produk,
                'stok' => $produk->stok,
                'ketersediaan' => $produk->ketersediaan
            ]);

            // CEK STOK - Jika stok > 0, TIDAK BISA DIHAPUS
            if ($produk->stok > 0) {
                Log::warning('⚠️ CANNOT DELETE PRODUCT WITH STOCK', [
                    'product_id' => $id,
                    'stock' => $produk->stok
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menghapus produk yang masih memiliki stok. Stok saat ini: ' . $produk->stok . '. Kosongkan stok terlebih dahulu.',
                    'error_type' => 'has_stock',
                    'current_stock' => $produk->stok
                ], 400);
            }

            // CEK APAKAH PRODUK ADA DI TRANSAKSI
            $transaksiCount = DB::table('transaksi')
                ->where('fid_produk', $id)
                ->count();

            Log::info("📊 TRANSACTION CHECK", [
                'product_id' => $id,
                'transaction_count' => $transaksiCount
            ]);

            // PERINGATAN JIKA ADA TRANSAKSI
            if ($transaksiCount > 0) {
                Log::warning('⚠️ PRODUCT HAS TRANSACTIONS - FORCE DELETING', [
                    'product_id' => $id,
                    'transaction_count' => $transaksiCount
                ]);
            }

            // HARD DELETE - HAPUS PERMANEN
            $produk->delete();

            DB::commit();
            
            Log::info("✅ PRODUCT HARD DELETED SUCCESS", ['product_id' => $id]);
            
            $message = 'Produk berhasil dihapus permanen';
            if ($transaksiCount > 0) {
                $message .= '. Produk ini memiliki ' . $transaksiCount . ' transaksi yang terkait. Data transaksi tetap ada tetapi referensi produk menjadi NULL.';
            }
            
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'id' => $id,
                    'action' => 'hard_delete',
                    'transaction_count' => $transaksiCount,
                    'deleted_at' => now()->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('💥 DELETE PRODUCT ERROR', [
                'product_id' => $id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus produk: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $produk = Produk::with('kategori')->find($id);
            
            if (!$produk) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $produk
            ]);

        } catch (\Exception $e) {
            Log::error('Error showing product:', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat produk'
            ], 500);
        }
    }

    public function getByCategory($categoryId)
    {
        try {
            $produk = Produk::where('fid_kategori', $categoryId)
                ->where('ketersediaan', 'tersedia')
                ->with('kategori')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $produk
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat produk'
            ], 500);
        }
    }
}