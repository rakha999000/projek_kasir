<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class KategoriController extends Controller
{
    public function index()
    {
        try {
            $kategori = Kategori::orderBy('created_at', 'desc')->get();
            
            // ✅ PERBAIKAN: Filter gambar yang masih path file
            $kategori->transform(function ($item) {
                // Jika gambar masih path file (bukan base64), set ke null
                if ($item->gambar && !str_starts_with($item->gambar, 'data:image')) {
                    Log::warning("Gambar kategori masih path file, di-set ke null: {$item->gambar}");
                    $item->gambar = null;
                }
                return $item;
            });

            return response()->json([
                'success' => true,
                'data' => $kategori,
                'message' => 'Data kategori berhasil dimuat'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat kategori: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('Store Category Request:', $request->all());

            $validator = Validator::make($request->all(), [
                'kategori' => 'required|string|max:255|unique:kategori,kategori',
                'gambar' => 'nullable|string' // Base64 image
            ], [
                'kategori.required' => 'Nama kategori wajib diisi',
                'kategori.unique' => 'Nama kategori sudah ada'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = [
                'kategori' => trim($request->kategori),
            ];

            // ✅ PERBAIKAN: Handle base64 image dengan validasi
            if ($request->has('gambar') && $request->gambar) {
                // Validasi base64 format
                if (str_starts_with($request->gambar, 'data:image')) {
                    $data['gambar'] = $request->gambar;
                    Log::info('Base64 image received for category');
                } else {
                    Log::warning('Invalid base64 format for category image, ignoring');
                    // Jangan simpan jika bukan base64 valid
                }
            }

            $kategori = Kategori::create($data);

            DB::commit();
            Log::info('Category created:', ['id' => $kategori->id]);

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil ditambahkan',
                'data' => $kategori
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error storing category:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menambah kategori: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $kategori = Kategori::find($id);
            
            if (!$kategori) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori tidak ditemukan'
                ], 404);
            }

            // Filter gambar jika masih path file
            if ($kategori->gambar && !str_starts_with($kategori->gambar, 'data:image')) {
                $kategori->gambar = null;
            }

            return response()->json([
                'success' => true,
                'data' => $kategori
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat kategori: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $kategori = Kategori::find($id);
            
            if (!$kategori) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori tidak ditemukan'
                ], 404);
            }

            Log::info('Update Category Request:', ['id' => $id, 'data' => $request->all()]);

            $validator = Validator::make($request->all(), [
                'kategori' => 'required|string|max:255|unique:kategori,kategori,' . $id,
                'gambar' => 'nullable|string'
            ], [
                'kategori.required' => 'Nama kategori wajib diisi',
                'kategori.unique' => 'Nama kategori sudah ada'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = [
                'kategori' => trim($request->kategori)
            ];

            // Handle gambar dengan validasi base64
            if ($request->has('gambar')) {
                if ($request->gambar === '' || $request->gambar === 'null' || $request->gambar === null) {
                    $data['gambar'] = null;
                } else if (str_starts_with($request->gambar, 'data:image')) {
                    $data['gambar'] = $request->gambar;
                    Log::info('Base64 image updated for category');
                } else {
                    Log::warning('Invalid base64 format for category image update, ignoring');
                    // Jangan update jika bukan base64 valid
                }
            }

            $kategori->update($data);

            DB::commit();
            Log::info('Category updated:', ['id' => $kategori->id]);

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil diperbarui',
                'data' => $kategori
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating category:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui kategori: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $kategori = Kategori::find($id);
            
            if (!$kategori) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori tidak ditemukan'
                ], 404);
            }

            // CEK APAKAH KATEGORI MASIH MEMILIKI PRODUK
            $produkCount = $kategori->produk()->count();
            
            if ($produkCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori tidak dapat dihapus karena masih memiliki ' . $produkCount . ' produk'
                ], 400);
            }

            $kategori->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting category:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kategori: ' . $e->getMessage()
            ], 500);
        }
    }
}