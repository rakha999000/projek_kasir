<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class TransaksiController extends Controller
{
    /**
     * Helper untuk waktu WIB
     */
    private function nowWIB()
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Helper untuk konversi ke string sesuai database
     */
    private function toDatabaseString($value)
    {
        return (string) $value;
    }

    /**
     * Get all transactions
     */
    public function index(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info('📋 Getting all transactions', [
                'current_admin_id' => $currentAdminId,
                'current_admin_level' => $currentAdminLevel
            ]);

            $query = DB::table('transaksi')
                ->select([
                    'id_transaksi',
                    'tanggal_pembelian',
                    'total_harga',
                    'total_keuntungan',
                    'fid_admin',
                    'fid_produk',
                    'detail',
                    'created_at',
                    'updated_at'
                ]);

            // ✅ FILTER BERDASARKAN LEVEL USER
            if ($currentAdminLevel === 'kasir') {
                // Kasir hanya bisa lihat transaksi sendiri
                $query->where('fid_admin', $currentAdminId);
                Log::info("👤 Kasir mode - only showing transactions for admin ID: {$currentAdminId}");
            }
            // Super admin bisa lihat semua (tidak perlu filter)

            $transaksi = $query->orderBy('created_at', 'desc')
                ->orderBy('id_transaksi', 'desc')
                ->get();

            // Ambil informasi admin untuk setiap transaksi
            $transaksi = $transaksi->map(function($transaction) {
                $admin = DB::table('admin')->where('id', $transaction->fid_admin)->first();
                $transaction->admin_name = $admin ? $admin->username : 'Admin ' . $transaction->fid_admin;
                $transaction->admin_level = $admin ? $admin->level : 'unknown';
                $transaction->admin_email = $admin ? $admin->email : '';
                return $transaction;
            });

            Log::info('✅ Transactions retrieved successfully', [
                'total_transactions' => $transaksi->count(),
                'current_admin_id' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data transaksi berhasil diambil',
                'data' => $transaksi,
                'total' => $transaksi->count(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s'),
                'current_admin_id' => $currentAdminId
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting transactions: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get transactions for current logged in kasir only
     */
    public function getMyTransactions(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info('📋 Getting my transactions only', [
                'current_admin_id' => $currentAdminId,
                'current_admin_level' => $currentAdminLevel
            ]);

            if (!$currentAdminId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin ID tidak ditemukan'
                ], 401);
            }

            // Hanya ambil transaksi untuk admin yang login
            $transaksi = DB::table('transaksi')
                ->select([
                    'id_transaksi',
                    'tanggal_pembelian',
                    'total_harga',
                    'total_keuntungan',
                    'fid_admin',
                    'fid_produk',
                    'detail',
                    'created_at',
                    'updated_at'
                ])
                ->where('fid_admin', $currentAdminId)
                ->orderBy('created_at', 'desc')
                ->orderBy('id_transaksi', 'desc')
                ->get();

            // Ambil informasi admin untuk setiap transaksi
            $transaksi = $transaksi->map(function($transaction) use ($currentAdminId) {
                $admin = DB::table('admin')->where('id', $transaction->fid_admin)->first();
                $transaction->admin_name = $admin ? $admin->username : 'Admin ' . $transaction->fid_admin;
                $transaction->admin_level = $admin ? $admin->level : 'unknown';
                $transaction->admin_email = $admin ? $admin->email : '';
                $transaction->is_current_user = ((int)$transaction->fid_admin === (int)$currentAdminId);
                return $transaction;
            });

            Log::info('✅ My transactions retrieved successfully', [
                'total_transactions' => $transaksi->count(),
                'admin_id' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data transaksi berhasil diambil',
                'data' => $transaksi,
                'total' => $transaksi->count(),
                'current_admin_id' => $currentAdminId,
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting my transactions: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get today's transactions for kasir dashboard
     */
    public function transaksiHariIni(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            $nowWIB = $this->nowWIB();
            $todayWIB = $nowWIB->format('Y-m-d');
            
            \Log::info('🔄 transaksiHariIni called', [
                'today_wib' => $todayWIB,
                'current_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'current_admin_id' => $currentAdminId
            ]);

            $query = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $todayWIB);

            // Filter berdasarkan level user
            if ($currentAdminLevel === 'kasir') {
                $query->where('fid_admin', $currentAdminId);
            }

            $todayTransactions = $query->get();

            // Tambahkan nama admin untuk setiap transaksi
            $todayTransactions = $todayTransactions->map(function($transaction) {
                $admin = DB::table('admin')->where('id', $transaction->fid_admin)->first();
                $transaction->admin_name = $admin ? $admin->username : 'Admin ' . $transaction->fid_admin;
                return $transaction;
            });

            \Log::info('🔍 Today transactions found:', [
                'count' => $todayTransactions->count(),
                'date_filter' => $todayWIB,
                'admin_id' => $currentAdminId
            ]);

            // Jika tidak ada transaksi, return data kosong
            if ($todayTransactions->count() === 0) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'total_penjualan' => 0,
                        'total_transaksi' => 0,
                        'total_keuntungan' => 0,
                        'produk_terlaris' => 'Belum ada data',
                        'transaksi_terbaru' => [],
                        'admin_stats' => []
                    ],
                    'message' => 'Tidak ada transaksi hari ini',
                    'debug' => [
                        'today_wib' => $todayWIB,
                        'current_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                        'transactions_count' => 0,
                        'current_admin_id' => $currentAdminId
                    ]
                ]);
            }

            // Hitung total penjualan
            $totalPenjualan = 0;
            foreach ($todayTransactions as $transaction) {
                $totalPenjualan += floatval($transaction->total_harga);
            }

            // Hitung total keuntungan
            $totalKeuntungan = 0;
            foreach ($todayTransactions as $transaction) {
                if ($transaction->total_keuntungan) {
                    $totalKeuntungan += floatval($transaction->total_keuntungan);
                }
            }

            // Statistik per admin
            $adminStats = [];
            foreach ($todayTransactions as $transaction) {
                $adminId = $transaction->fid_admin;
                if (!isset($adminStats[$adminId])) {
                    $admin = DB::table('admin')->where('id', $adminId)->first();
                    $adminStats[$adminId] = [
                        'admin_id' => $adminId,
                        'admin_name' => $admin ? $admin->username : 'Admin ' . $adminId,
                        'total_transaksi' => 0,
                        'total_penjualan' => 0,
                        'total_keuntungan' => 0
                    ];
                }
                $adminStats[$adminId]['total_transaksi']++;
                $adminStats[$adminId]['total_penjualan'] += floatval($transaction->total_harga);
                $adminStats[$adminId]['total_keuntungan'] += floatval($transaction->total_keuntungan);
            }

            // Ambil 5 transaksi terbaru
            $query = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $todayWIB)
                ->select([
                    'id_transaksi',
                    'tanggal_pembelian',
                    'total_harga',
                    'total_keuntungan',
                    'fid_admin',
                    'detail',
                    'created_at',
                    'updated_at'
                ])
                ->orderBy('created_at', 'desc')
                ->orderBy('id_transaksi', 'desc')
                ->limit(5);

            if ($currentAdminLevel === 'kasir') {
                $query->where('fid_admin', $currentAdminId);
            }

            $transaksiTerbaru = $query->get();

            // Tambahkan nama admin untuk transaksi terbaru
            $transaksiTerbaru = $transaksiTerbaru->map(function($transaction) {
                $admin = DB::table('admin')->where('id', $transaction->fid_admin)->first();
                $transaction->admin_name = $admin ? $admin->username : 'Admin ' . $transaction->fid_admin;
                return $transaction;
            });

            // Produk terlaris sederhana
            $produkTerlaris = 'Belum ada data';
            $productStats = [];
            foreach ($todayTransactions as $transaction) {
                if ($transaction->detail) {
                    $detail = json_decode($transaction->detail, true);
                    if (isset($detail['items']) && is_array($detail['items'])) {
                        foreach ($detail['items'] as $item) {
                            $productId = $item['id_produk'] ?? 'unknown';
                            if (!isset($productStats[$productId])) {
                                $productStats[$productId] = [
                                    'product_id' => $productId,
                                    'product_name' => $item['nama_produk'] ?? 'Produk ' . $productId,
                                    'total_sold' => 0,
                                    'quantity' => 0
                                ];
                            }
                            $productStats[$productId]['total_sold'] += $item['subtotal'] ?? 0;
                            $productStats[$productId]['quantity'] += $item['quantity'] ?? 0;
                        }
                    }
                }
            }

            if (!empty($productStats)) {
                usort($productStats, function($a, $b) {
                    return $b['total_sold'] <=> $a['total_sold'];
                });
                $topProduct = $productStats[0];
                $produkTerlaris = "{$topProduct['product_name']} ({$topProduct['quantity']} item terjual)";
            }

            \Log::info('✅ Today transactions processed successfully', [
                'total_penjualan' => $totalPenjualan,
                'total_transaksi' => $todayTransactions->count(),
                'total_keuntungan' => $totalKeuntungan,
                'today_wib' => $todayWIB,
                'admin_count' => count($adminStats),
                'current_admin_id' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'total_penjualan' => $totalPenjualan,
                    'total_transaksi' => $todayTransactions->count(),
                    'total_keuntungan' => $totalKeuntungan,
                    'produk_terlaris' => $produkTerlaris,
                    'transaksi_terbaru' => $transaksiTerbaru,
                    'admin_stats' => array_values($adminStats),
                    'product_stats' => array_values($productStats)
                ],
                'message' => 'Data transaksi hari ini berhasil diambil',
                'debug' => [
                    'today_wib' => $todayWIB,
                    'current_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                    'transactions_count' => $todayTransactions->count(),
                    'current_admin_id' => $currentAdminId
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('❌ Error in transaksiHariIni: ' . $e->getMessage());
            \Log::error('❌ Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => true,
                'data' => [
                    'total_penjualan' => 0,
                    'total_transaksi' => 0,
                    'total_keuntungan' => 0,
                    'produk_terlaris' => 'Belum ada data',
                    'transaksi_terbaru' => [],
                    'admin_stats' => []
                ],
                'message' => 'Data transaksi hari ini (default)',
                'error' => $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Get single transaction by ID
     */
    public function show($id, Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            $transaksi = DB::table('transaksi')
                ->where('id_transaksi', $id)
                ->first();

            if (!$transaksi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi tidak ditemukan'
                ], 404);
            }

            // Permission check: Kasir hanya bisa lihat transaksi sendiri
            if ($currentAdminLevel === 'kasir' && $transaksi->fid_admin != $currentAdminId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk melihat transaksi ini'
                ], 403);
            }

            // Get admin info
            $admin = DB::table('admin')->where('id', $transaksi->fid_admin)->first();
            $transaksi->admin_name = $admin ? $admin->username : 'Admin ' . $transaksi->fid_admin;
            $transaksi->admin_level = $admin ? $admin->level : 'unknown';
            $transaksi->admin_email = $admin ? $admin->email : '';
            $transaksi->is_current_user = ((int)$transaksi->fid_admin === (int)$currentAdminId);

            return response()->json([
                'success' => true,
                'data' => $transaksi,
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Error getting transaction: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store new transaction - FIXED untuk ambil admin dari headers
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $nowWIB = $this->nowWIB();
            
            Log::info('💾 Storing new transaction', [
                'request_data' => $request->all(),
                'headers' => $request->headers->all()
            ]);

            // ===== FIXED: AMBIL USER INFO DARI HEADERS =====
            $adminId = $request->header('X-Admin-ID');
            $adminUsername = $request->header('X-Admin-Username', 'Kasir');
            $adminLevel = $request->header('X-Admin-Level', 'kasir');
            
            Log::info('👤 User info from headers:', [
                'id' => $adminId,
                'username' => $adminUsername,
                'level' => $adminLevel
            ]);

            // ===== FIXED: VALIDASI ADMIN ID =====
            if (!$adminId) {
                Log::error('❌ X-Admin-ID header is missing!');
                return response()->json([
                    'success' => false,
                    'message' => 'Admin ID tidak ditemukan. Silakan login ulang.'
                ], 401);
            }

            // ===== FIXED: VALIDASI ADMIN DI DATABASE =====
            $admin = DB::table('admin')->where('id', $adminId)->first();
            
            if (!$admin) {
                Log::error("❌ Admin tidak ditemukan di database: ID {$adminId}");
                return response()->json([
                    'success' => false,
                    'message' => 'Akun admin tidak ditemukan di database'
                ], 404);
            }

            // Pastikan admin aktif
            if ($admin->status !== 'on') {
                Log::error("❌ Admin tidak aktif: ID {$adminId}, Status: {$admin->status}");
                return response()->json([
                    'success' => false,
                    'message' => 'Akun admin tidak aktif. Hubungi super admin.'
                ], 403);
            }

            // ===== FIXED: GUNAKAN ADMIN DARI DATABASE =====
            // Tidak perlu override karena admin sudah ditemukan
            // Simpan informasi admin yang benar
            $adminId = $admin->id; // ✅ Pastikan ID dari database
            $adminUsername = $admin->username;
            $adminLevel = $admin->level;
            $adminEmail = $admin->email;
            
            Log::info('✅ Admin verified:', [
                'id' => $adminId,
                'username' => $adminUsername,
                'level' => $adminLevel,
                'status' => $admin->status,
                'email' => $adminEmail
            ]);

            // Validasi data yang sesuai dengan frontend
            $validator = Validator::make($request->all(), [
                'items' => 'required|array|min:1',
                'items.*.id_produk' => 'required|integer|exists:produk,id_produk',
                'items.*.nama_produk' => 'required|string',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.harga' => 'required|numeric|min:0',
                'items.*.subtotal' => 'required|numeric|min:0',
                'total_harga' => 'required|numeric|min:0',
                'total_keuntungan' => 'required|numeric|min:0',
                'payment_method' => 'required|string|in:tunai,non_tunai',
                'invoice_data' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                Log::warning('❌ Validation failed', $validator->errors()->toArray());
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            Log::info('👤 User info for transaction:', [
                'admin_id' => $adminId,
                'admin_name' => $adminUsername,
                'admin_level' => $adminLevel,
                'admin_email' => $adminEmail,
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s')
            ]);

            // Prepare items detail
            $itemsDetail = collect($request->items)->map(function ($item) {
                return [
                    'id_produk' => $item['id_produk'],
                    'nama_produk' => $item['nama_produk'],
                    'quantity' => $item['quantity'],
                    'harga' => $item['harga'],
                    'subtotal' => $item['subtotal'],
                    'added_at' => now()->format('Y-m-d H:i:s')
                ];
            })->toArray();

            // ===== FIXED: Simpan admin info di detail =====
            $detailData = [
                'items' => $itemsDetail,
                'payment_method' => $request->payment_method,
                'admin_info' => [
                    'id' => $adminId,
                    'username' => $adminUsername,
                    'level' => $adminLevel,
                    'email' => $adminEmail
                ],
                'timestamp_wib' => $nowWIB->toISOString(),
                'created_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'transaction_date' => $nowWIB->format('Y-m-d'),
                'total_harga' => $request->total_harga,
                'total_keuntungan' => $request->total_keuntungan,
                'kasir_name' => $adminUsername // ✅ Tambahkan untuk frontend
            ];

            // Tambahkan invoice_data jika ada
            if ($request->has('invoice_data') && is_array($request->invoice_data)) {
                $detailData['invoice_data'] = $request->invoice_data;
            }

            $detail = json_encode($detailData);

            // Cek panjang detail (max 255 karakter)
            if (strlen($detail) > 255) {
                // Jika terlalu panjang, sederhanakan
                $detail = json_encode([
                    'items_count' => count($itemsDetail),
                    'payment_method' => $request->payment_method,
                    'admin_id' => $adminId,
                    'admin_name' => $adminUsername,
                    'kasir_name' => $adminUsername, // ✅ Simpan nama kasir
                    'timestamp_wib' => $nowWIB->toISOString(),
                    'total_harga' => $request->total_harga,
                    'total_keuntungan' => $request->total_keuntungan
                ]);
                
                Log::warning('⚠️ Detail too long, simplified', [
                    'original_length' => strlen(json_encode($detailData)),
                    'simplified_length' => strlen($detail)
                ]);
            }

            // Gunakan produk pertama atau default 0
            $firstProductId = isset($request->items[0]['id_produk']) ? $request->items[0]['id_produk'] : 0;

            // Konversi ke string sesuai database
            $totalHargaString = $this->toDatabaseString($request->total_harga);
            $totalKeuntunganString = $this->toDatabaseString($request->total_keuntungan);

            // ===== FIXED: Simpan dengan fid_admin yang benar =====
            $transaksiId = DB::table('transaksi')->insertGetId([
                'tanggal_pembelian' => $nowWIB->format('Y-m-d'),
                'total_harga' => $totalHargaString,
                'total_keuntungan' => $totalKeuntunganString,
                'fid_admin' => $adminId, // ✅ INI YANG DIPERBAIKI - ADMIN ID YANG BENAR
                'fid_produk' => $firstProductId,
                'detail' => $detail,
                'created_at' => $nowWIB,
                'updated_at' => $nowWIB
            ]);

            Log::info('📝 Transaction saved to database:', [
                'transaction_id' => $transaksiId,
                'tanggal_pembelian_wib' => $nowWIB->format('Y-m-d'),
                'created_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'total_harga' => $totalHargaString,
                'total_keuntungan' => $totalKeuntunganString,
                'fid_admin' => $adminId, // ✅ YANG DISIMPAN ADALAH ID KASIR YANG LOGIN
                'admin_name' => $adminUsername,
                'admin_level' => $adminLevel,
                'admin_email' => $adminEmail,
                'fid_produk' => $firstProductId,
                'detail_length' => strlen($detail),
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s')
            ]);

            // Update stok produk
            foreach ($request->items as $item) {
                $affected = DB::table('produk')
                    ->where('id_produk', $item['id_produk'])
                    ->decrement('stok', $item['quantity']);
                
                if ($affected === 0) {
                    Log::warning('⚠️ Product stock not found or zero:', [
                        'product_id' => $item['id_produk']
                    ]);
                    
                    // Cek apakah produk ada
                    $product = DB::table('produk')->where('id_produk', $item['id_produk'])->first();
                    if (!$product) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Produk dengan ID {$item['id_produk']} tidak ditemukan"
                        ], 404);
                    }
                    
                    // Cek stok
                    if ($product->stok < $item['quantity']) {
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Stok produk {$product->nama_produk} tidak mencukupi. Stok tersedia: {$product->stok}"
                        ], 400);
                    }
                } else {
                    Log::info('📦 Updated product stock:', [
                        'product_id' => $item['id_produk'],
                        'quantity_sold' => $item['quantity'],
                        'new_stock' => DB::table('produk')->where('id_produk', $item['id_produk'])->value('stok')
                    ]);
                }
            }

            DB::commit();

            Log::info('✅ Transaction stored successfully', [
                'transaction_id' => $transaksiId,
                'total_harga' => $totalHargaString,
                'total_keuntungan' => $totalKeuntunganString,
                'items_count' => count($request->items),
                'detail_length' => strlen($detail),
                'created_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'admin_info' => [
                    'id' => $adminId,
                    'name' => $adminUsername,
                    'level' => $adminLevel,
                    'email' => $adminEmail
                ]
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses!',
                'data' => [
                    'id_transaksi' => $transaksiId,
                    'tanggal_pembelian' => $nowWIB->format('Y-m-d'),
                    'total_harga' => $totalHargaString,
                    'total_keuntungan' => $totalKeuntunganString,
                    'fid_admin' => $adminId,
                    'admin_info' => [
                        'id' => $adminId,
                        'username' => $adminUsername,
                        'email' => $adminEmail,
                        'level' => $adminLevel
                    ],
                    'fid_produk' => $firstProductId,
                    'payment_method' => $request->payment_method,
                    'items_count' => count($request->items),
                    'created_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                    'timestamp_wib' => $nowWIB->toISOString(),
                    'kasir_name' => $adminUsername // ✅ UNTUK FRONTEND
                ],
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error creating transaction: ' . $e->getMessage());
            Log::error('❌ Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses transaksi: ' . $e->getMessage(),
                'debug' => [
                    'error' => $e->getMessage(),
                    'request_data' => $request->all(),
                    'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
                ]
            ], 500);
        }
    }

    /**
     * Delete transaction - FIXED untuk permission check
     */
    public function destroy($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $nowWIB = $this->nowWIB();
            
            Log::info('🗑️ Deleting transaction:', [
                'transaction_id' => $id,
                'current_admin_id' => $currentAdminId,
                'current_admin_level' => $currentAdminLevel
            ]);

            // Cek apakah transaksi ada
            $transaction = DB::table('transaksi')
                ->where('id_transaksi', $id)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi tidak ditemukan'
                ], 404);
            }

            // ===== FIXED: PERMISSION CHECK =====
            // Kasir hanya bisa hapus transaksi sendiri
            if ($currentAdminLevel === 'kasir' && $transaction->fid_admin != $currentAdminId) {
                Log::warning('🚫 Delete access denied', [
                    'transaction_admin' => $transaction->fid_admin,
                    'current_admin' => $currentAdminId
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya bisa menghapus transaksi Anda sendiri'
                ], 403);
            }

            // Coba parsing detail untuk mengembalikan stok
            try {
                $detail = json_decode($transaction->detail, true);
                
                if (isset($detail['items']) && is_array($detail['items'])) {
                    foreach ($detail['items'] as $item) {
                        if (isset($item['id_produk']) && isset($item['quantity'])) {
                            // Kembalikan stok produk
                            DB::table('produk')
                                ->where('id_produk', $item['id_produk'])
                                ->increment('stok', $item['quantity']);
                            
                            Log::info('📦 Stock returned for product:', [
                                'product_id' => $item['id_produk'],
                                'quantity' => $item['quantity']
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error parsing transaction detail for stock return:', [
                    'error' => $e->getMessage(),
                    'detail' => $transaction->detail
                ]);
            }

            // Hapus transaksi
            $deleted = DB::table('transaksi')
                ->where('id_transaksi', $id)
                ->delete();

            if ($deleted === 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus transaksi'
                ], 400);
            }

            DB::commit();

            Log::info('✅ Transaction deleted successfully', [
                'transaction_id' => $id,
                'deleted_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'deleted_by_admin' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dihapus',
                'data' => [
                    'id_transaksi' => $id,
                    'tanggal_pembelian' => $transaction->tanggal_pembelian,
                    'total_harga' => $transaction->total_harga,
                    'deleted_at_wib' => $nowWIB->toISOString(),
                    'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                    'deleted_by' => $currentAdminId
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error deleting transaction: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus transaksi: ' . $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    /**
     * Update transaction - FIXED untuk permission check
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $nowWIB = $this->nowWIB();
            
            Log::info('✏️ Updating transaction:', [
                'transaction_id' => $id, 
                'data' => $request->all(),
                'current_admin_id' => $currentAdminId
            ]);

            // Validasi data
            $validator = Validator::make($request->all(), [
                'tanggal_pembelian' => 'sometimes|date',
                'total_harga' => 'sometimes|numeric|min:0',
                'total_keuntungan' => 'sometimes|numeric|min:0',
                'fid_admin' => 'sometimes|integer',
                'fid_produk' => 'sometimes|integer',
                'detail' => 'sometimes|string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            // Cek apakah transaksi ada
            $transaction = DB::table('transaksi')
                ->where('id_transaksi', $id)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi tidak ditemukan'
                ], 404);
            }

            // ===== FIXED: PERMISSION CHECK =====
            // Kasir hanya bisa update transaksi sendiri
            if ($currentAdminLevel === 'kasir' && $transaction->fid_admin != $currentAdminId) {
                Log::warning('🚫 Update access denied', [
                    'transaction_admin' => $transaction->fid_admin,
                    'current_admin' => $currentAdminId
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya bisa mengedit transaksi Anda sendiri'
                ], 403);
            }

            // Prepare update data
            $updateData = [];
            
            if ($request->has('tanggal_pembelian')) {
                $updateData['tanggal_pembelian'] = $request->tanggal_pembelian;
            }
            
            if ($request->has('total_harga')) {
                $updateData['total_harga'] = $this->toDatabaseString($request->total_harga);
            }
            
            if ($request->has('total_keuntungan')) {
                $updateData['total_keuntungan'] = $this->toDatabaseString($request->total_keuntungan);
            }
            
            if ($request->has('fid_admin')) {
                // Hanya super admin yang bisa ubah fid_admin
                if ($currentAdminLevel === 'super_admin') {
                    $updateData['fid_admin'] = $request->fid_admin;
                }
            }
            
            if ($request->has('fid_produk')) {
                $updateData['fid_produk'] = $request->fid_produk;
            }
            
            if ($request->has('detail')) {
                $updateData['detail'] = $request->detail;
            }
            
            $updateData['updated_at'] = $nowWIB;

            // Update transaksi
            $affected = DB::table('transaksi')
                ->where('id_transaksi', $id)
                ->update($updateData);

            if ($affected === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada perubahan data'
                ], 400);
            }

            Log::info('✅ Transaction updated successfully', [
                'transaction_id' => $id,
                'updated_data' => $updateData,
                'updated_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'updated_by' => $currentAdminId
            ]);

            // Ambil data terbaru
            $updatedTransaction = DB::table('transaksi')
                ->where('id_transaksi', $id)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diperbarui',
                'data' => $updatedTransaction,
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error updating transaction: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    /**
     * Get dashboard statistics - FIXED untuk filter per admin
     */
    public function getDashboardStats(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $nowWIB = $this->nowWIB();
            
            Log::info('📊 Getting dashboard statistics', [
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'today_wib' => $nowWIB->format('Y-m-d'),
                'current_admin_id' => $currentAdminId
            ]);

            // Base query
            $query = DB::table('transaksi')->whereNotNull('total_harga');
            
            // Filter berdasarkan level user
            if ($currentAdminLevel === 'kasir') {
                $query->where('fid_admin', $currentAdminId);
            }

            // Total Pendapatan
            $totalPendapatan = $query->clone()
                ->selectRaw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total')
                ->value('total') ?? 0;

            // Total Transaksi
            $totalTransaksi = $query->clone()->count();

            // Pendapatan Hari Ini (WIB)
            $todayWIB = $nowWIB->format('Y-m-d');
            $pendapatanHariIniQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $todayWIB)
                ->whereNotNull('total_harga');

            if ($currentAdminLevel === 'kasir') {
                $pendapatanHariIniQuery->where('fid_admin', $currentAdminId);
            }

            $pendapatanHariIni = $pendapatanHariIniQuery
                ->selectRaw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total')
                ->value('total') ?? 0;

            // Transaksi Hari Ini (WIB)
            $transaksiHariIniQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $todayWIB);

            if ($currentAdminLevel === 'kasir') {
                $transaksiHariIniQuery->where('fid_admin', $currentAdminId);
            }

            $transaksiHariIni = $transaksiHariIniQuery->count();

            // Total Keuntungan
            $totalKeuntunganQuery = DB::table('transaksi')
                ->whereNotNull('total_keuntungan');

            if ($currentAdminLevel === 'kasir') {
                $totalKeuntunganQuery->where('fid_admin', $currentAdminId);
            }

            $totalKeuntungan = $totalKeuntunganQuery
                ->selectRaw('COALESCE(SUM(CAST(total_keuntungan AS DECIMAL(10,2))), 0) as total')
                ->value('total') ?? 0;

            // Keuntungan Hari Ini (WIB)
            $keuntunganHariIniQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $todayWIB)
                ->whereNotNull('total_keuntungan');

            if ($currentAdminLevel === 'kasir') {
                $keuntunganHariIniQuery->where('fid_admin', $currentAdminId);
            }

            $keuntunganHariIni = $keuntunganHariIniQuery
                ->selectRaw('COALESCE(SUM(CAST(total_keuntungan AS DECIMAL(10,2))), 0) as total')
                ->value('total') ?? 0;

            // Rata-rata transaksi
            $rataRataTransaksi = $totalTransaksi > 0 ? $totalPendapatan / $totalTransaksi : 0;

            // Data untuk chart (7 hari terakhir)
            $chartData = $this->getChartDataWIB($currentAdminId, $currentAdminLevel);

            // Transaksi Terbaru (5 terbaru) dengan info admin
            $transaksiTerbaruQuery = DB::table('transaksi')
                ->select(
                    'id_transaksi as id',
                    'tanggal_pembelian',
                    'total_harga as amount',
                    'total_keuntungan as profit',
                    'fid_admin',
                    'detail',
                    'created_at'
                )
                ->orderBy('created_at', 'desc')
                ->orderBy('id_transaksi', 'desc')
                ->limit(5);

            if ($currentAdminLevel === 'kasir') {
                $transaksiTerbaruQuery->where('fid_admin', $currentAdminId);
            }

            $transaksiTerbaru = $transaksiTerbaruQuery->get();

            // Tambahkan info admin untuk transaksi terbaru
            $transaksiTerbaru = $transaksiTerbaru->map(function($transaction) use ($currentAdminId) {
                $admin = DB::table('admin')->where('id', $transaction->fid_admin)->first();
                $transaction->admin_name = $admin ? $admin->username : 'Admin ' . $transaction->fid_admin;
                $transaction->admin_level = $admin ? $admin->level : 'unknown';
                $transaction->is_current_user = ((int)$transaction->fid_admin === (int)$currentAdminId);
                return $transaction;
            });

            Log::info('✅ Dashboard stats retrieved successfully', [
                'total_pendapatan' => $totalPendapatan,
                'total_transaksi' => $totalTransaksi,
                'total_keuntungan' => $totalKeuntungan,
                'pendapatan_hari_ini' => $pendapatanHariIni,
                'today_wib' => $todayWIB,
                'current_admin_id' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'total_pendapatan' => (float)$totalPendapatan,
                    'total_transaksi' => $totalTransaksi,
                    'pendapatan_hari_ini' => (float)$pendapatanHariIni,
                    'transaksi_hari_ini' => $transaksiHariIni,
                    'rata_rata_transaksi' => (float)$rataRataTransaksi,
                    'total_keuntungan' => (float)$totalKeuntungan,
                    'keuntungan_hari_ini' => (float)$keuntunganHariIni,
                    'transaksi_terbaru' => $transaksiTerbaru,
                    'chart_data' => $chartData
                ],
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'today_wib' => $todayWIB,
                'current_admin_id' => $currentAdminId
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting dashboard stats: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    /**
     * Get chart data for 7 days - FIXED untuk filter per admin
     */
    private function getChartDataWIB($adminId = null, $adminLevel = null)
    {
        $nowWIB = $this->nowWIB();
        $dates = [];
        $revenueData = [];
        $transactionData = [];
        $profitData = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $dateWIB = $nowWIB->copy()->subDays($i)->format('Y-m-d');
            $dates[] = $nowWIB->copy()->subDays($i)->format('D');
            
            // Base query untuk revenue
            $revenueQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $dateWIB)
                ->whereNotNull('total_harga');
            
            // Base query untuk transactions
            $transactionsQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $dateWIB);
            
            // Base query untuk profit
            $profitQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $dateWIB)
                ->whereNotNull('total_keuntungan');
            
            // Filter berdasarkan admin jika kasir
            if ($adminLevel === 'kasir' && $adminId) {
                $revenueQuery->where('fid_admin', $adminId);
                $transactionsQuery->where('fid_admin', $adminId);
                $profitQuery->where('fid_admin', $adminId);
            }
            
            // Revenue for the day
            $revenue = $revenueQuery
                ->selectRaw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total')
                ->value('total') ?? 0;
            $revenueData[] = (float)$revenue;
            
            // Transactions for the day
            $transactions = $transactionsQuery->count();
            $transactionData[] = $transactions;
            
            // Profit for the day
            $profit = $profitQuery
                ->selectRaw('COALESCE(SUM(CAST(total_keuntungan AS DECIMAL(10,2))), 0) as total')
                ->value('total') ?? 0;
            $profitData[] = (float)$profit;
        }
        
        return [
            'dates' => $dates,
            'revenue' => $revenueData,
            'transactions' => $transactionData,
            'profit' => $profitData,
            'date_range_wib' => [
                'start' => $nowWIB->copy()->subDays(6)->format('Y-m-d'),
                'end' => $nowWIB->format('Y-m-d')
            ],
            'filtered_by_admin' => $adminLevel === 'kasir' ? $adminId : null
        ];
    }

    /**
     * Get laporan bulanan (POST method) - FIXED untuk filter per admin
     */
    public function getLaporanBulanan(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $nowWIB = $this->nowWIB();
            
            Log::info('📊 Getting laporan bulanan (POST)', [
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'current_admin_id' => $currentAdminId
            ]);

            $validator = Validator::make($request->all(), [
                'bulan' => 'required|integer|between:1,12',
                'tahun' => 'required|integer|min:2020|max:' . (date('Y') + 1)
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            $bulan = $request->bulan;
            $tahun = $request->tahun;

            Log::info('📅 Processing laporan for:', [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'current_admin_id' => $currentAdminId
            ]);

            // Data harian untuk bulan yang dipilih
            $dataHarian = $this->getDataHarianWIB($bulan, $tahun, $currentAdminId, $currentAdminLevel);
            
            // Data perbandingan 3 bulan terakhir
            $dataPerbandingan = $this->getDataPerbandinganWIB($bulan, $tahun, $currentAdminId, $currentAdminLevel);
            
            // Total untuk bulan ini
            $totalPendapatanBulanan = collect($dataHarian)->sum('total_pendapatan');
            $totalKeuntunganBulanan = collect($dataHarian)->sum('total_keuntungan');
            $totalTransaksiBulanan = collect($dataHarian)->sum('jumlah_transaksi');

            // Hitung pertumbuhan vs bulan sebelumnya
            $pertumbuhanPendapatan = $this->hitungPertumbuhanPendapatanWIB($bulan, $tahun, $totalPendapatanBulanan, $currentAdminId, $currentAdminLevel);

            $responseData = [
                'total_pendapatan_bulanan' => (float)$totalPendapatanBulanan,
                'total_keuntungan_bulanan' => (float)$totalKeuntunganBulanan,
                'total_transaksi_bulanan' => $totalTransaksiBulanan,
                'rata_rata_transaksi_bulanan' => $totalTransaksiBulanan > 0 ? $totalPendapatanBulanan / $totalTransaksiBulanan : 0,
                'rata_rata_keuntungan' => $totalTransaksiBulanan > 0 ? $totalKeuntunganBulanan / $totalTransaksiBulanan : 0,
                'margin_keuntungan' => $totalPendapatanBulanan > 0 ? ($totalKeuntunganBulanan / $totalPendapatanBulanan) * 100 : 0,
                'pertumbuhan_pendapatan' => $pertumbuhanPendapatan,
                'data_harian' => $dataHarian,
                'data_perbandingan' => $dataPerbandingan,
                'periode' => [
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'nama_bulan' => Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y')
                ],
                'filtered_by_admin' => $currentAdminLevel === 'kasir' ? $currentAdminId : null
            ];

            Log::info('✅ Laporan bulanan generated successfully', [
                'total_pendapatan' => $totalPendapatanBulanan,
                'total_keuntungan' => $totalKeuntunganBulanan,
                'total_transaksi' => $totalTransaksiBulanan,
                'periode' => $responseData['periode']['nama_bulan'],
                'current_admin_id' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Laporan bulanan berhasil diambil',
                'data' => $responseData,
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting laporan bulanan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    /**
     * Get data harian untuk bulan tertentu - FIXED untuk filter per admin
     */
    private function getDataHarianWIB($bulan, $tahun, $adminId = null, $adminLevel = null)
    {
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
        $dataHarian = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
            
            $query = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $date);
            
            // Filter berdasarkan admin jika kasir
            if ($adminLevel === 'kasir' && $adminId) {
                $query->where('fid_admin', $adminId);
            }

            $dailyData = $query->select([
                    DB::raw('COUNT(*) as jumlah_transaksi'),
                    DB::raw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total_pendapatan'),
                    DB::raw('COALESCE(SUM(CAST(total_keuntungan AS DECIMAL(10,2))), 0) as total_keuntungan')
                ])
                ->first();

            $totalPendapatan = (float)$dailyData->total_pendapatan;
            $totalKeuntungan = (float)$dailyData->total_keuntungan;
            $jumlahTransaksi = (int)$dailyData->jumlah_transaksi;

            $dataHarian[] = [
                'tanggal' => $date,
                'hari' => Carbon::parse($date)->translatedFormat('l'),
                'jumlah_transaksi' => $jumlahTransaksi,
                'total_pendapatan' => $totalPendapatan,
                'total_keuntungan' => $totalKeuntungan,
                'rata_rata_transaksi' => $jumlahTransaksi > 0 ? $totalPendapatan / $jumlahTransaksi : 0,
                'margin' => $totalPendapatan > 0 ? ($totalKeuntungan / $totalPendapatan) * 100 : 0,
                'admin_id' => $adminLevel === 'kasir' ? $adminId : null
            ];
        }

        return $dataHarian;
    }

    /**
     * Get data perbandingan 3 bulan terakhir - FIXED untuk filter per admin
     */
    private function getDataPerbandinganWIB($bulan, $tahun, $adminId = null, $adminLevel = null)
    {
        $dataPerbandingan = [];
        
        for ($i = 2; $i >= 0; $i--) {
            $targetBulan = $bulan - $i;
            $targetTahun = $tahun;
            
            if ($targetBulan <= 0) {
                $targetBulan += 12;
                $targetTahun--;
            }
            
            $bulanNama = Carbon::createFromDate($targetTahun, $targetBulan, 1)->translatedFormat('F Y');
            
            $query = DB::table('transaksi')
                ->whereYear('tanggal_pembelian', $targetTahun)
                ->whereMonth('tanggal_pembelian', $targetBulan);
            
            // Filter berdasarkan admin jika kasir
            if ($adminLevel === 'kasir' && $adminId) {
                $query->where('fid_admin', $adminId);
            }

            $monthlyData = $query->select([
                    DB::raw('COUNT(*) as total_transaksi'),
                    DB::raw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total_pendapatan'),
                    DB::raw('COALESCE(SUM(CAST(total_keuntungan AS DECIMAL(10,2))), 0) as total_keuntungan')
                ])
                ->first();

            $dataPerbandingan[] = [
                'bulan' => $bulanNama,
                'total_transaksi' => (int)$monthlyData->total_transaksi,
                'total_pendapatan' => (float)$monthlyData->total_pendapatan,
                'total_keuntungan' => (float)$monthlyData->total_keuntungan,
                'rata_rata_transaksi' => (int)$monthlyData->total_transaksi > 0 ? 
                    (float)$monthlyData->total_pendapatan / (int)$monthlyData->total_transaksi : 0,
                'margin' => (float)$monthlyData->total_pendapatan > 0 ? 
                    ((float)$monthlyData->total_keuntungan / (float)$monthlyData->total_pendapatan) * 100 : 0,
                'admin_id' => $adminLevel === 'kasir' ? $adminId : null
            ];
        }

        return $dataPerbandingan;
    }

    /**
     * Hitung pertumbuhan pendapatan vs bulan sebelumnya - FIXED untuk filter per admin
     */
    private function hitungPertumbuhanPendapatanWIB($bulan, $tahun, $pendapatanSekarang, $adminId = null, $adminLevel = null)
    {
        $bulanSebelumnya = $bulan - 1;
        $tahunSebelumnya = $tahun;
        
        if ($bulanSebelumnya <= 0) {
            $bulanSebelumnya = 12;
            $tahunSebelumnya--;
        }
        
        $query = DB::table('transaksi')
            ->whereYear('tanggal_pembelian', $tahunSebelumnya)
            ->whereMonth('tanggal_pembelian', $bulanSebelumnya);
        
        // Filter berdasarkan admin jika kasir
        if ($adminLevel === 'kasir' && $adminId) {
            $query->where('fid_admin', $adminId);
        }

        $pendapatanSebelumnya = $query
            ->selectRaw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total')
            ->value('total') ?? 0;

        if ($pendapatanSebelumnya == 0) {
            return $pendapatanSekarang > 0 ? 100 : 0;
        }

        return (($pendapatanSekarang - $pendapatanSebelumnya) / $pendapatanSebelumnya) * 100;
    }

    /**
     * Debug function untuk cek data transaksi dan admin
     */
    public function debugTransaksiAdmin(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $nowWIB = $this->nowWIB();
            
            Log::info('🔍 Debug transaksi & admin called', [
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'current_admin_id' => $currentAdminId
            ]);

            // Cek semua data transaksi (filter untuk kasir)
            $query = DB::table('transaksi')
                ->select('id_transaksi', 'total_harga', 'total_keuntungan', 'fid_admin', 'tanggal_pembelian', 'detail', 'created_at')
                ->orderBy('created_at', 'desc');

            if ($currentAdminLevel === 'kasir') {
                $query->where('fid_admin', $currentAdminId);
            }

            $semuaTransaksi = $query->limit(10)->get();

            // Cek semua admin
            $semuaAdmin = DB::table('admin')
                ->select('id', 'username', 'email', 'level', 'status')
                ->orderBy('id', 'asc')
                ->get();

            // Mapping transaksi dengan admin
            $transaksiWithAdmin = [];
            foreach ($semuaTransaksi as $transaksi) {
                $admin = DB::table('admin')->where('id', $transaksi->fid_admin)->first();
                $transaksiWithAdmin[] = [
                    'id_transaksi' => $transaksi->id_transaksi,
                    'tanggal_pembelian' => $transaksi->tanggal_pembelian,
                    'total_harga' => $transaksi->total_harga,
                    'fid_admin' => $transaksi->fid_admin,
                    'admin_name' => $admin ? $admin->username : 'NOT FOUND',
                    'admin_level' => $admin ? $admin->level : 'NOT FOUND',
                    'created_at' => $transaksi->created_at
                ];
            }

            // Cek transaksi hari ini (WIB)
            $todayWIB = $nowWIB->format('Y-m-d');
            $todayQuery = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $todayWIB)
                ->select('id_transaksi', 'fid_admin', 'total_harga', 'created_at');

            if ($currentAdminLevel === 'kasir') {
                $todayQuery->where('fid_admin', $currentAdminId);
            }

            $transaksiHariIni = $todayQuery->orderBy('created_at', 'desc')->get();

            $transaksiHariIniWithAdmin = $transaksiHariIni->map(function($transaksi) {
                $admin = DB::table('admin')->where('id', $transaksi->fid_admin)->first();
                return [
                    'id_transaksi' => $transaksi->id_transaksi,
                    'fid_admin' => $transaksi->fid_admin,
                    'admin_name' => $admin ? $admin->username : 'NOT FOUND',
                    'total_harga' => $transaksi->total_harga,
                    'created_at' => $transaksi->created_at
                ];
            });

            return response()->json([
                'success' => true,
                'debug_info' => [
                    'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                    'today_wib' => $todayWIB,
                    'current_admin' => [
                        'id' => $currentAdminId,
                        'level' => $currentAdminLevel
                    ],
                    'total_transaksi' => $semuaTransaksi->count(),
                    'total_admin' => $semuaAdmin->count(),
                    'all_admin' => $semuaAdmin,
                    'recent_transactions' => $transaksiWithAdmin,
                    'today_transactions' => $transaksiHariIniWithAdmin,
                    'today_transactions_count' => $transaksiHariIni->count()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error in debug transaksi admin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    /**
     * Get transaksi by admin - untuk halaman laporan
     */
    public function getTransaksiByAdmin(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $adminId = $request->get('admin_id');
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            
            Log::info('📊 Getting transactions by admin', [
                'request_admin_id' => $adminId,
                'current_admin_id' => $currentAdminId,
                'current_admin_level' => $currentAdminLevel,
                'start_date' => $startDate,
                'end_date' => $endDate
            ]);

            $query = DB::table('transaksi')
                ->select([
                    'id_transaksi',
                    'tanggal_pembelian',
                    'total_harga',
                    'total_keuntungan',
                    'fid_admin',
                    'fid_produk',
                    'detail',
                    'created_at',
                    'updated_at'
                ]);

            // Permission check: Kasir hanya bisa lihat transaksi sendiri
            if ($currentAdminLevel === 'kasir') {
                $query->where('fid_admin', $currentAdminId);
                Log::info("👤 Kasir mode - only showing own transactions: {$currentAdminId}");
            } else if ($adminId) {
                // Super admin bisa filter by admin
                $query->where('fid_admin', $adminId);
            }

            if ($startDate) {
                $query->whereDate('tanggal_pembelian', '>=', $startDate);
            }

            if ($endDate) {
                $query->whereDate('tanggal_pembelian', '<=', $endDate);
            }

            $transactions = $query->orderBy('created_at', 'desc')->get();

            // Tambahkan informasi admin untuk setiap transaksi
            $transactions = $transactions->map(function($transaction) use ($currentAdminId) {
                $admin = DB::table('admin')->where('id', $transaction->fid_admin)->first();
                $transaction->admin_name = $admin ? $admin->username : 'Admin ' . $transaction->fid_admin;
                $transaction->admin_level = $admin ? $admin->level : 'unknown';
                $transaction->admin_email = $admin ? $admin->email : '';
                $transaction->is_current_user = ((int)$transaction->fid_admin === (int)$currentAdminId);
                return $transaction;
            });

            Log::info('✅ Transactions by admin retrieved', [
                'count' => $transactions->count(),
                'requested_admin_id' => $adminId,
                'current_admin_id' => $currentAdminId
            ]);

            return response()->json([
                'success' => true,
                'data' => $transactions,
                'total' => $transactions->count(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s'),
                'current_admin_id' => $currentAdminId
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting transactions by admin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check server time - untuk debugging timezone
     */
    public function checkTime()
    {
        $nowWIB = $this->nowWIB();
        $nowUTC = Carbon::now('UTC');
        $nowSystem = now();
        
        return response()->json([
            'success' => true,
            'times' => [
                'wib' => [
                    'datetime' => $nowWIB->format('Y-m-d H:i:s'),
                    'timezone' => $nowWIB->timezoneName,
                    'timestamp' => $nowWIB->timestamp
                ],
                'utc' => [
                    'datetime' => $nowUTC->format('Y-m-d H:i:s'),
                    'timezone' => $nowUTC->timezoneName,
                    'timestamp' => $nowUTC->timestamp
                ],
                'system' => [
                    'datetime' => $nowSystem->format('Y-m-d H:i:s'),
                    'timezone' => config('app.timezone', 'UTC'),
                    'timestamp' => $nowSystem->timestamp
                ],
                'difference' => [
                    'wib_vs_utc' => $nowWIB->diffInHours($nowUTC) . ' hours',
                    'wib_vs_system' => $nowWIB->diffInHours($nowSystem) . ' hours'
                ]
            ],
            'config' => [
                'app_timezone' => config('app.timezone'),
                'db_timezone' => config('database.timezone', 'not set')
            ]
        ]);
    }

    /**
     * Get product modal from database
     */
    private function getProductModal($productId)
    {
        try {
            $product = DB::table('produk')
                ->where('id_produk', $productId)
                ->select('modal')
                ->first();
                
            return $product ? floatval($product->modal) : 0;
        } catch (\Exception $e) {
            Log::error('❌ Error getting product modal: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get laporan harian - FIXED untuk filter per admin
     */
    public function getLaporanHarian(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $tanggal = $request->get('tanggal', date('Y-m-d'));

            $query = DB::table('transaksi')
                ->whereDate('tanggal_pembelian', $tanggal);

            // Filter berdasarkan level user
            if ($currentAdminLevel === 'kasir') {
                $query->where('fid_admin', $currentAdminId);
            }

            $dataHarian = $query->select([
                    DB::raw('COUNT(*) as jumlah_transaksi'),
                    DB::raw('COALESCE(SUM(CAST(total_harga AS DECIMAL(10,2))), 0) as total_pendapatan'),
                    DB::raw('COALESCE(SUM(CAST(total_keuntungan AS DECIMAL(10,2))), 0) as total_keuntungan')
                ])
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'tanggal' => $tanggal,
                    'jumlah_transaksi' => (int)$dataHarian->jumlah_transaksi,
                    'total_pendapatan' => (float)$dataHarian->total_pendapatan,
                    'total_keuntungan' => (float)$dataHarian->total_keuntungan,
                    'rata_rata_transaksi' => (int)$dataHarian->jumlah_transaksi > 0 ? 
                        (float)$dataHarian->total_pendapatan / (int)$dataHarian->jumlah_transaksi : 0,
                    'admin_id' => $currentAdminLevel === 'kasir' ? $currentAdminId : null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting laporan harian: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get laporan perbandingan - FIXED untuk filter per admin
     */
    public function getLaporanPerbandingan(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            $bulan = $request->get('bulan', date('m'));
            $tahun = $request->get('tahun', date('Y'));

            $dataPerbandingan = $this->getDataPerbandinganWIB($bulan, $tahun, $currentAdminId, $currentAdminLevel);

            return response()->json([
                'success' => true,
                'data' => $dataPerbandingan
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting laporan perbandingan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get laporan bulanan (GET method) - FIXED untuk filter per admin
     */
    public function getLaporanBulananGet(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info('📊 Getting laporan bulanan (GET)', [
                'current_admin_id' => $currentAdminId
            ]);

            $bulan = $request->get('bulan', date('m'));
            $tahun = $request->get('tahun', date('Y'));

            Log::info('📅 Processing laporan for:', [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'current_admin_id' => $currentAdminId
            ]);

            // Data harian untuk bulan yang dipilih
            $dataHarian = $this->getDataHarianWIB($bulan, $tahun, $currentAdminId, $currentAdminLevel);
            
            // Data perbandingan 3 bulan terakhir
            $dataPerbandingan = $this->getDataPerbandinganWIB($bulan, $tahun, $currentAdminId, $currentAdminLevel);
            
            // Total untuk bulan ini
            $totalPendapatanBulanan = collect($dataHarian)->sum('total_pendapatan');
            $totalKeuntunganBulanan = collect($dataHarian)->sum('total_keuntungan');
            $totalTransaksiBulanan = collect($dataHarian)->sum('jumlah_transaksi');

            // Hitung pertumbuhan vs bulan sebelumnya
            $pertumbuhanPendapatan = $this->hitungPertumbuhanPendapatanWIB($bulan, $tahun, $totalPendapatanBulanan, $currentAdminId, $currentAdminLevel);

            $responseData = [
                'total_pendapatan_bulanan' => (float)$totalPendapatanBulanan,
                'total_keuntungan_bulanan' => (float)$totalKeuntunganBulanan,
                'total_transaksi_bulanan' => $totalTransaksiBulanan,
                'rata_rata_transaksi_bulanan' => $totalTransaksiBulanan > 0 ? $totalPendapatanBulanan / $totalTransaksiBulanan : 0,
                'rata_rata_keuntungan' => $totalTransaksiBulanan > 0 ? $totalKeuntunganBulanan / $totalTransaksiBulanan : 0,
                'margin_keuntungan' => $totalPendapatanBulanan > 0 ? ($totalKeuntunganBulanan / $totalPendapatanBulanan) * 100 : 0,
                'pertumbuhan_pendapatan' => $pertumbuhanPendapatan,
                'data_harian' => $dataHarian,
                'data_perbandingan' => $dataPerbandingan,
                'filtered_by_admin' => $currentAdminLevel === 'kasir' ? $currentAdminId : null
            ];

            return response()->json([
                'success' => true,
                'message' => 'Laporan bulanan berhasil diambil',
                'data' => $responseData
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error getting laporan bulanan (GET): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Simple test transaction - untuk debugging
     */
    public function storeSimple(Request $request)
    {
        try {
            $nowWIB = $this->nowWIB();
            
            Log::info('🧪 TEST: Storing simple transaction', [
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s'),
                'headers' => $request->headers->all()
            ]);

            // Ambil admin ID dari headers
            $adminId = $request->header('X-Admin-ID', 1);
            $adminUsername = $request->header('X-Admin-Username', 'Kasir');
            
            // Validasi minimal
            $validator = Validator::make($request->all(), [
                'total_harga' => 'required|numeric|min:0',
                'payment_method' => 'required|string|in:tunai,non_tunai'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            $transaksiId = DB::table('transaksi')->insertGetId([
                'tanggal_pembelian' => $nowWIB->format('Y-m-d'),
                'total_harga' => $this->toDatabaseString($request->total_harga),
                'total_keuntungan' => $this->toDatabaseString($request->total_keuntungan ?? 0),
                'fid_admin' => $adminId, // ✅ Simpan admin ID dari header
                'fid_produk' => 1,
                'detail' => json_encode([
                    'test' => 'simple transaction',
                    'created_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                    'admin_id' => $adminId,
                    'admin_name' => $adminUsername,
                    'kasir_name' => $adminUsername // ✅ Tambahkan nama kasir
                ]),
                'created_at' => $nowWIB,
                'updated_at' => $nowWIB
            ]);

            Log::info('✅ Simple transaction created', [
                'transaction_id' => $transaksiId,
                'fid_admin' => $adminId,
                'admin_name' => $adminUsername
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transaksi sederhana berhasil!',
                'data' => [
                    'id_transaksi' => $transaksiId,
                    'total_harga' => $request->total_harga,
                    'created_at_wib' => $nowWIB->format('Y-m-d H:i:s'),
                    'timestamp_wib' => $nowWIB->toISOString(),
                    'fid_admin' => $adminId,
                    'admin_name' => $adminUsername,
                    'kasir_name' => $adminUsername // ✅ Untuk frontend
                ],
                'server_time_wib' => $nowWIB->format('Y-m-d H:i:s')
            ], 201);

        } catch (\Exception $e) {
            Log::error('❌ Error in simple transaction: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'server_time_wib' => $this->nowWIB()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    /**
     * Calculate total profit from items
     */
    private function calculateTotalProfit($items)
    {
        $totalProfit = 0;
        
        foreach ($items as $item) {
            $modal = $this->getProductModal($item['id_produk']);
            $profitPerItem = $item['harga'] - $modal;
            $totalProfit += $profitPerItem * $item['quantity'];
        }
        
        return $totalProfit;
    }

    /**
     * Debug keuntungan
     */
    public function debugKeuntungan()
    {
        try {
            $products = DB::table('produk')->limit(5)->get();
            $debugInfo = [];
            
            foreach ($products as $product) {
                $debugInfo[] = [
                    'id_produk' => $product->id_produk,
                    'nama_produk' => $product->nama_produk,
                    'harga_jual' => $product->harga_jual,
                    'modal' => $product->modal,
                    'keuntungan_calculated' => floatval($product->harga_jual) - floatval($product->modal)
                ];
            }
            
            return response()->json([
                'success' => true,
                'debug_info' => $debugInfo
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}