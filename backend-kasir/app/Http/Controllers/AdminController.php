<?php
// app/Http/Controllers/AdminController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    /**
     * Get all admins with permission check - FIXED
     */
    public function index(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            if (!$currentAdminId) {
                $currentAdminId = 1;
                $currentAdminLevel = 'super_admin';
            }

            Log::info("🔍 Fetching admins - Current Admin: {$currentAdminId}, Level: {$currentAdminLevel}");

            // ✅ FIX: Hapus 'phone_verified' dari SELECT karena tidak ada di tabel
            $query = DB::table('admin')->select(
                'id', 
                'username', 
                'email', 
                'phone', 
                'level', 
                'gambar', 
                'status', 
                'login_attemps', 
                'last_login', 
                'created_at', 
                'updated_at'
            );
            
            if ($currentAdminLevel === 'super_admin') {
                $query->where('id', '!=', $currentAdminId);
                Log::info("👑 Super admin mode - tampilkan semua admin kecuali diri sendiri");
            } else if ($currentAdminLevel === 'kasir') {
                $query->where('id', $currentAdminId);
                Log::info("👤 Kasir mode - hanya tampilkan data diri");
            } else {
                $query->where('id', $currentAdminId);
            }

            $admins = $query->orderBy('created_at', 'desc')->get();
            
            Log::info("📊 Found {$admins->count()} admins after filtering");

            $adminsWithPermission = $admins->map(function($admin) use ($currentAdminLevel, $currentAdminId) {
                $admin->phone_masked = $admin->phone ? $this->maskPhoneNumber($admin->phone) : null;
                $admin->can_edit = $this->canEditAdmin($currentAdminLevel, $currentAdminId, $admin);
                $admin->can_delete = $this->canDeleteAdmin($currentAdminLevel, $currentAdminId, $admin);
                $admin->can_toggle_status = $this->canToggleStatus($currentAdminLevel, $currentAdminId, $admin);
                $admin->can_reset_password = $this->canResetPassword($currentAdminLevel, $currentAdminId, $admin);
                $admin->can_verify_phone = $this->canVerifyPhone($currentAdminLevel, $currentAdminId, $admin);
                $admin->is_pending_registration = $admin->status === 'off' && $admin->level === 'kasir';
                $admin->is_current_user = ((int)$admin->id === (int)$currentAdminId);
                return $admin;
            });
            
            return response()->json([
                'success' => true,
                'message' => 'Data admin berhasil diambil',
                'data' => $adminsWithPermission,
                'total' => $adminsWithPermission->count(),
                'current_admin_level' => $currentAdminLevel,
                'current_admin_id' => $currentAdminId,
                'hidden_current_user' => true
            ]);
        } catch (\Exception $e) {
            Log::error('Admin Index Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single admin by ID - FIXED
     */
    public function show($id, Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info("🔍 Fetching admin ID: {$id} - Current Admin: {$currentAdminId}");

            $admin = DB::table('admin')
                ->select(
                    'id', 
                    'username', 
                    'email', 
                    'phone', 
                    'level', 
                    'gambar', 
                    'status', 
                    'login_attemps', 
                    'last_login', 
                    'created_at', 
                    'updated_at'
                )
                ->where('id', $id)
                ->first();
            
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ($currentAdminLevel === 'kasir' && $admin->id != $currentAdminId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk melihat data admin ini'
                ], 403);
            }

            $admin->phone_masked = $admin->phone ? $this->maskPhoneNumber($admin->phone) : null;
            $admin->can_edit = $this->canEditAdmin($currentAdminLevel, $currentAdminId, $admin);
            $admin->can_delete = $this->canDeleteAdmin($currentAdminLevel, $currentAdminId, $admin);
            $admin->can_toggle_status = $this->canToggleStatus($currentAdminLevel, $currentAdminId, $admin);
            $admin->can_reset_password = $this->canResetPassword($currentAdminLevel, $currentAdminId, $admin);
            $admin->can_verify_phone = $this->canVerifyPhone($currentAdminLevel, $currentAdminId, $admin);
            $admin->is_pending_registration = $admin->status === 'off' && $admin->level === 'kasir';
            $admin->is_current_user = ((int)$admin->id === (int)$currentAdminId);

            return response()->json([
                'success' => true,
                'data' => $admin
            ]);
        } catch (\Exception $e) {
            Log::error('Admin Show Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create new admin - FIXED
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info("🆕 Create admin request - Level: {$currentAdminLevel}");

            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa membuat admin baru'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'username' => 'required|unique:admin|min:3|max:255',
                'password' => 'required|min:6|max:10',
                'email' => 'required|email|unique:admin|max:255',
                'phone' => 'nullable|string|max:20|unique:admin,phone',
                'level' => 'required|in:super_admin,kasir',
                'status' => 'sometimes|in:on,off,blokir'
            ], [
                'username.required' => 'Username harus diisi',
                'username.unique' => 'Username sudah digunakan',
                'password.required' => 'Password harus diisi',
                'password.min' => 'Password minimal 6 karakter',
                'password.max' => 'Password maksimal 10 karakter',
                'email.required' => 'Email harus diisi',
                'email.email' => 'Format email tidak valid',
                'email.unique' => 'Email sudah digunakan',
                'phone.unique' => 'Nomor WhatsApp sudah digunakan',
                'level.required' => 'Level harus dipilih'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            $adminData = [
                'username' => $request->username,
                'password' => $request->password,
                'email' => $request->email,
                'phone' => $request->phone ? $this->formatPhoneNumber($request->phone) : null,
                'level' => $request->level,
                'status' => $request->status ?? 'on',
                'login_attemps' => 0,
                'gambar' => null,
                'created_at' => now(),
                'updated_at' => now()
            ];

            $adminId = DB::table('admin')->insertGetId($adminData);
            $admin = DB::table('admin')->where('id', $adminId)->first();

            DB::commit();
            Log::info("✅ Admin created successfully: {$admin->username}");

            return response()->json([
                'success' => true,
                'message' => 'Admin berhasil dibuat',
                'data' => $admin
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Store Admin Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update admin data - FIXED
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info("✏️ Update admin request - ID: {$id}", $request->all());
            
            $admin = DB::table('admin')->where('id', $id)->first();
            
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if (!$this->canEditAdmin($currentAdminLevel, $currentAdminId, $admin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengedit admin ini'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'username' => 'required|unique:admin,username,' . $id . ',id|min:3|max:255',
                'email' => 'required|email|unique:admin,email,' . $id . ',id|max:255',
                'phone' => 'nullable|string|max:20|unique:admin,phone,' . $id . ',id',
                'level' => 'sometimes|in:super_admin,kasir',
                'status' => 'sometimes|in:on,off,blokir'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            $updateData = [
                'username' => $request->username,
                'email' => $request->email,
                'updated_at' => now()
            ];

            if ($request->has('phone')) {
                if ($request->phone !== $admin->phone) {
                    $updateData['phone'] = $request->phone ? $this->formatPhoneNumber($request->phone) : null;
                }
            }

            if ($request->has('level') && $currentAdminLevel === 'super_admin') {
                $updateData['level'] = $request->level;
            }

            if ($request->has('status') && $currentAdminLevel === 'super_admin') {
                $updateData['status'] = $request->status;
            }

            $affected = DB::table('admin')
                ->where('id', $id)
                ->update($updateData);

            if ($affected) {
                $updatedAdmin = DB::table('admin')->where('id', $id)->first();
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Admin berhasil diupdate',
                    'data' => $updatedAdmin
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada perubahan yang dilakukan'
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Admin Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * UPDATE PROFILE - FIXED
     */
    public function updateProfile(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('🔄 Update Profile Request Received', [
                'data' => $request->all()
            ]);

            $validator = Validator::make($request->all(), [
                'id' => 'required|integer|exists:admin,id',
                'username' => 'required|string|min:3|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|string|max:20',
                'level' => 'sometimes|in:super_admin,kasir',
                'status' => 'sometimes|in:on,off,blokir',
                'gambar' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }

            $id = $request->id;
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ($currentAdminLevel === 'super_admin') {
                $canEdit = ($id == $currentAdminId) || ($admin->level === 'kasir');
                
                if (!$canEdit) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Super admin tidak bisa mengedit super admin lain'
                    ], 403);
                }
            } else if ($currentAdminLevel === 'kasir') {
                if ($id != $currentAdminId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kasir hanya bisa mengedit profil sendiri'
                    ], 403);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Level admin tidak valid'
                ], 403);
            }

            if ($request->username !== $admin->username) {
                $existingUsername = DB::table('admin')
                    ->where('username', $request->username)
                    ->where('id', '!=', $id)
                    ->first();

                if ($existingUsername) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Username sudah digunakan oleh admin lain'
                    ], 400);
                }
            }

            if ($request->email !== $admin->email) {
                $existingEmail = DB::table('admin')
                    ->where('email', $request->email)
                    ->where('id', '!=', $id)
                    ->first();

                if ($existingEmail) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Email sudah digunakan oleh admin lain'
                    ], 400);
                }
            }

            if ($request->has('phone') && $request->phone !== $admin->phone) {
                $existingPhone = DB::table('admin')
                    ->where('phone', $this->formatPhoneNumber($request->phone))
                    ->where('id', '!=', $id)
                    ->first();

                if ($existingPhone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nomor WhatsApp sudah digunakan oleh admin lain'
                    ], 400);
                }
            }

            $updateData = [
                'username' => $request->username,
                'email' => $request->email,
                'updated_at' => now()
            ];

            if ($request->has('phone')) {
                $formattedPhone = $request->phone ? $this->formatPhoneNumber($request->phone) : null;
                if ($formattedPhone !== $admin->phone) {
                    $updateData['phone'] = $formattedPhone;
                }
            }

            if ($request->has('status') && $id != $currentAdminId && $currentAdminLevel === 'super_admin') {
                $updateData['status'] = $request->status;
            }

            if ($request->has('level') && $id != $currentAdminId && $currentAdminLevel === 'super_admin') {
                $updateData['level'] = $request->level;
            }

            if ($request->has('gambar')) {
                if ($request->gambar === '' || $request->gambar === 'null' || $request->gambar === null) {
                    $updateData['gambar'] = null;
                } else {
                    $updateData['gambar'] = $request->gambar;
                }
            }

            $affected = DB::table('admin')
                ->where('id', $id)
                ->update($updateData);

            if ($affected === false) {
                throw new \Exception('Database update failed');
            }

            $updatedAdmin = DB::table('admin')
                ->where('id', $id)
                ->first();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Profil berhasil diperbarui',
                'data' => $updatedAdmin
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('🚨 Update Profile Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * UPLOAD PHOTO
     */
    public function uploadPhoto(Request $request, $id = null)
    {
        DB::beginTransaction();
        try {
            Log::info('🔄 Upload Photo Request');

            $currentAdminId = $request->header('X-Admin-ID');
            $targetId = $id ?: $request->id;
            
            if (!$targetId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID admin diperlukan'
                ], 400);
            }

            $admin = DB::table('admin')->where('id', $targetId)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ((int)$currentAdminId !== (int)$targetId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya bisa mengupload foto profil sendiri'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'gambar' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $gambar = $request->gambar;

            if (str_starts_with($gambar, 'data:image')) {
                $affected = DB::table('admin')
                    ->where('id', $targetId)
                    ->update([
                        'gambar' => $gambar,
                        'updated_at' => now()
                    ]);

                if ($affected) {
                    $updatedAdmin = DB::table('admin')
                        ->where('id', $targetId)
                        ->select('id', 'username', 'email', 'phone', 'gambar', 'level', 'status')
                        ->first();
                    
                    DB::commit();
                    
                    return response()->json([
                        'success' => true,
                        'message' => 'Foto profil berhasil diupload',
                        'data' => $updatedAdmin
                    ]);
                } else {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal mengupload foto profil'
                    ], 500);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Format gambar tidak valid. Gunakan format base64 image.'
                ], 400);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('🚨 Upload Photo Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * CHANGE PASSWORD
     */
    public function changePassword(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('🔄 Change Password Request');

            $validator = Validator::make($request->all(), [
                'id' => 'required|integer|exists:admin,id',
                'oldPassword' => 'required|string|min:6|max:10',
                'newPassword' => 'required|string|min:6|max:10',
                'confirmPassword' => 'required|string|same:newPassword'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $id = $request->id;
            $oldPassword = $request->oldPassword;
            $newPassword = $request->newPassword;
            $currentAdminId = $request->header('X-Admin-ID');

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ((int)$currentAdminId !== (int)$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya bisa mengganti password sendiri'
                ], 403);
            }

            if ($oldPassword !== $admin->password) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password lama tidak sesuai'
                ], 400);
            }

            if ($oldPassword === $newPassword) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password baru harus berbeda dengan password lama'
                ], 400);
            }

            $affected = DB::table('admin')
                ->where('id', $id)
                ->update([
                    'password' => $newPassword,
                    'login_attemps' => 0,
                    'updated_at' => now()
                ]);

            if ($affected) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Password berhasil diubah'
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengubah password'
                ], 500);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('🚨 Change Password Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * DELETE ADMIN - FIXED: Hapus juga semua transaksi terkait
     */
    public function destroy($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info("🗑️ Delete admin request - ID: {$id}");
            
            $admin = DB::table('admin')->where('id', $id)->first();
            
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if (!$this->canDeleteAdmin($currentAdminLevel, $currentAdminId, $admin)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus admin ini'
                ], 403);
            }

            // ✅ CEK APAKAH ADMIN INI KASIR
            if ($admin->level === 'kasir') {
                Log::info("📊 Menghapus kasir dengan ID: {$id} - Akan menghapus semua transaksi terkait");
                
                // Hitung jumlah transaksi yang akan dihapus
                $transaksiCount = DB::table('transaksi')
                    ->where('fid_admin', $id)
                    ->count();
                
                Log::info("📊 Jumlah transaksi yang akan dihapus: {$transaksiCount}");
                
                // ✅ HAPUS SEMUA TRANSAKSI TERKAIT DULU
                if ($transaksiCount > 0) {
                    $deletedTransaksi = DB::table('transaksi')
                        ->where('fid_admin', $id)
                        ->delete();
                    
                    Log::info("✅ Berhasil menghapus {$deletedTransaksi} transaksi untuk kasir ID: {$id}");
                }
            }

            // ✅ HAPUS ADMIN
            $affected = DB::table('admin')->where('id', $id)->delete();

            if ($affected) {
                DB::commit();
                
                $message = $admin->level === 'kasir' 
                    ? 'Kasir dan semua riwayat transaksinya berhasil dihapus' 
                    : 'Admin berhasil dihapus';
                
                Log::info("✅ Admin ID: {$id} berhasil dihapus" . ($admin->level === 'kasir' ? " beserta semua transaksinya" : ""));
                
                return response()->json([
                    'success' => true,
                    'message' => $message
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus admin'
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 Delete Admin Error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET CURRENT ADMIN - FIXED
     */
    public function getCurrentAdmin(Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            
            if (!$currentAdminId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak terautentikasi'
                ], 401);
            }

            $admin = DB::table('admin')
                ->select(
                    'id', 
                    'username', 
                    'email', 
                    'phone', 
                    'level', 
                    'gambar', 
                    'status', 
                    'login_attemps', 
                    'last_login', 
                    'created_at', 
                    'updated_at'
                )
                ->where('id', $currentAdminId)
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            $admin->phone_masked = $admin->phone ? $this->maskPhoneNumber($admin->phone) : null;

            return response()->json([
                'success' => true,
                'data' => $admin
            ]);
        } catch (\Exception $e) {
            Log::error('Get Current Admin Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET PENDING REGISTRATIONS - FIXED
     */
    public function getPendingRegistrations(Request $request)
    {
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa melihat pendaftaran pending'
                ], 403);
            }

            $pendingRegistrations = DB::table('admin')
                ->select(
                    'id', 
                    'username', 
                    'email', 
                    'phone', 
                    'level', 
                    'gambar', 
                    'status', 
                    'created_at'
                )
                ->where('level', 'kasir')
                ->where('status', 'off')
                ->orderBy('created_at', 'desc')
                ->get();

            $pendingRegistrations = $pendingRegistrations->map(function($admin) {
                $admin->phone_masked = $admin->phone ? $this->maskPhoneNumber($admin->phone) : null;
                return $admin;
            });

            return response()->json([
                'success' => true,
                'data' => $pendingRegistrations,
                'total' => $pendingRegistrations->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Get Pending Registrations Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET REGISTRATION STATISTICS - FIXED
     */
    public function getRegistrationStats(Request $request)
    {
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa melihat statistik pendaftaran'
                ], 403);
            }

            $totalKasir = DB::table('admin')->where('level', 'kasir')->count();
            $pendingKasir = DB::table('admin')->where('level', 'kasir')->where('status', 'off')->count();
            $activeKasir = DB::table('admin')->where('level', 'kasir')->where('status', 'on')->count();
            $blockedKasir = DB::table('admin')->where('level', 'kasir')->where('status', 'blokir')->count();
            
            $todayRegistrations = DB::table('admin')
                ->where('level', 'kasir')
                ->whereDate('created_at', now()->toDateString())
                ->count();

            $thisWeekRegistrations = DB::table('admin')
                ->where('level', 'kasir')
                ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->count();

            $thisMonthRegistrations = DB::table('admin')
                ->where('level', 'kasir')
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_kasir' => $totalKasir,
                    'pending' => $pendingKasir,
                    'active' => $activeKasir,
                    'blocked' => $blockedKasir,
                    'today_registrations' => $todayRegistrations,
                    'this_week_registrations' => $thisWeekRegistrations,
                    'this_month_registrations' => $thisMonthRegistrations,
                    'pending_percentage' => $totalKasir > 0 ? round(($pendingKasir / $totalKasir) * 100, 2) : 0,
                    'active_percentage' => $totalKasir > 0 ? round(($activeKasir / $totalKasir) * 100, 2) : 0
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get Registration Stats Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET PROFILE BY ID - FIXED
     */
    public function getProfile($id, Request $request)
    {
        try {
            $currentAdminId = $request->header('X-Admin-ID');
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            Log::info("🔍 Get profile by ID: {$id}");

            $admin = DB::table('admin')
                ->select(
                    'id', 
                    'username', 
                    'email', 
                    'phone', 
                    'level', 
                    'gambar', 
                    'status', 
                    'login_attemps', 
                    'last_login', 
                    'created_at', 
                    'updated_at'
                )
                ->where('id', $id)
                ->first();
            
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            // Permission check
            if ($currentAdminLevel === 'kasir' && $admin->id != $currentAdminId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk melihat profil ini'
                ], 403);
            }

            $admin->phone_masked = $admin->phone ? $this->maskPhoneNumber($admin->phone) : null;
            $admin->is_current_user = ((int)$admin->id === (int)$currentAdminId);

            return response()->json([
                'success' => true,
                'data' => $admin
            ]);
        } catch (\Exception $e) {
            Log::error('Get Profile Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * APPROVE REGISTRATION
     */
    public function approveRegistration($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa menyetujui pendaftaran'
                ], 403);
            }

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ($admin->level !== 'kasir' || $admin->status !== 'off') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya bisa menyetujui pendaftaran kasir yang pending'
                ], 400);
            }

            $affected = DB::table('admin')
                ->where('id', $id)
                ->update([
                    'status' => 'on',
                    'login_attemps' => 0,
                    'updated_at' => now()
                ]);

            if ($affected) {
                $updatedAdmin = DB::table('admin')->where('id', $id)->first();
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Pendaftaran kasir berhasil disetujui',
                    'data' => $updatedAdmin
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyetujui pendaftaran'
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Approve Registration Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * REJECT REGISTRATION
     */
    public function rejectRegistration($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa menolak pendaftaran'
                ], 403);
            }

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ($admin->level !== 'kasir' || $admin->status !== 'off') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya bisa menolak pendaftaran kasir yang pending'
                ], 400);
            }

            // ✅ HAPUS JUGA TRANSAKSI KASIR INI (JIKA ADA)
            $transaksiCount = DB::table('transaksi')
                ->where('fid_admin', $id)
                ->count();
            
            if ($transaksiCount > 0) {
                DB::table('transaksi')
                    ->where('fid_admin', $id)
                    ->delete();
                Log::info("✅ Menghapus {$transaksiCount} transaksi untuk kasir ID: {$id} yang ditolak");
            }

            // ✅ HAPUS ADMIN
            $affected = DB::table('admin')->where('id', $id)->delete();

            if ($affected) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Pendaftaran kasir berhasil ditolak' . ($transaksiCount > 0 ? ' dan transaksinya dihapus' : '')
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menolak pendaftaran'
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Reject Registration Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * RESET PASSWORD (SUPER ADMIN ONLY)
     */
    public function resetPassword($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa mereset password'
                ], 403);
            }

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            $defaultPassword = 'password123';
            $affected = DB::table('admin')
                ->where('id', $id)
                ->update([
                    'password' => $defaultPassword,
                    'login_attemps' => 0,
                    'updated_at' => now()
                ]);

            if ($affected) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Password berhasil direset ke default: password123'
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mereset password'
                ], 500);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Reset Password Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ACTIVATE ADMIN - FIXED: Reset login attempts ke 0
     */
    public function activate($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            $currentAdminId = $request->header('X-Admin-ID');
            
            Log::info('🔓 ACTIVATE ADMIN CALLED', [
                'target_id' => $id,
                'by_admin' => $currentAdminId,
                'level' => $currentAdminLevel
            ]);
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa mengaktifkan admin'
                ], 403);
            }

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            // CEK: Jangan biarkan super admin mengaktifkan super admin lain
            if ($admin->level === 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat mengaktifkan super admin lain'
                ], 403);
            }

            Log::info('📋 Admin sebelum diaktifkan', [
                'id' => $admin->id,
                'username' => $admin->username,
                'current_status' => $admin->status,
                'current_attempts' => $admin->login_attemps
            ]);

            // PENTING: Reset login_attemps ke 0 saat mengaktifkan!
            $affected = DB::table('admin')
                ->where('id', $id)
                ->update([
                    'status' => 'on',
                    'login_attemps' => 0,  // RESET KE 0!
                    'updated_at' => now()
                ]);

            Log::info('📝 Update result', ['affected_rows' => $affected]);

            if ($affected) {
                DB::commit();
                
                // Cek setelah update
                $updatedAdmin = DB::table('admin')
                    ->where('id', $id)
                    ->select('id', 'username', 'status', 'login_attemps')
                    ->first();
                
                Log::info('✅ Admin diaktifkan dengan attempts di-reset', [
                    'id' => $updatedAdmin->id,
                    'status' => $updatedAdmin->status,
                    'login_attemps' => $updatedAdmin->login_attemps // Harusnya 0
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Admin berhasil diaktifkan dan login attempts di-reset ke 0'
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengaktifkan admin'
                ], 500);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 Activate Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * DEACTIVATE ADMIN
     */
    public function deactivate($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            $currentAdminId = $request->header('X-Admin-ID');
            
            Log::info('🔒 DEACTIVATE ADMIN CALLED', [
                'target_id' => $id,
                'by_admin' => $currentAdminId,
                'level' => $currentAdminLevel
            ]);
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa menonaktifkan admin'
                ], 403);
            }

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ($admin->level === 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menonaktifkan super admin lain'
                ], 403);
            }

            $affected = DB::table('admin')
                ->where('id', $id)
                ->update([
                    'status' => 'off',
                    'updated_at' => now()
                ]);

            if ($affected) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Admin berhasil dinonaktifkan'
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menonaktifkan admin'
                ], 500);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 Deactivate Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * BLOCK ADMIN
     */
    public function blockAdmin($id, Request $request)
    {
        DB::beginTransaction();
        try {
            $currentAdminLevel = $request->header('X-Admin-Level');
            $currentAdminId = $request->header('X-Admin-ID');
            
            Log::info('🚫 BLOCK ADMIN CALLED', [
                'target_id' => $id,
                'by_admin' => $currentAdminId,
                'level' => $currentAdminLevel
            ]);
            
            if ($currentAdminLevel !== 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya super admin yang bisa memblokir admin'
                ], 403);
            }

            $admin = DB::table('admin')->where('id', $id)->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            if ($admin->level === 'super_admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat memblokir super admin lain'
                ], 403);
            }

            $affected = DB::table('admin')
                ->where('id', $id)
                ->update([
                    'status' => 'blokir',
                    'updated_at' => now()
                ]);

            if ($affected) {
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Admin berhasil diblokir'
                ]);
            } else {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memblokir admin'
                ], 500);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 Block Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET ALL KASIR FOR LAPORAN - FIXED
     */
    public function getKasirForLaporan(Request $request)
    {
        try {
            $kasirList = DB::table('admin')
                ->where('level', 'kasir')
                ->orderBy('username', 'asc')
                ->get();

            $formattedKasir = $kasirList->map(function($kasir) {
                return [
                    'id' => (int)$kasir->id,
                    'username' => $kasir->username,
                    'email' => $kasir->email,
                    'phone' => $kasir->phone ? $this->maskPhoneNumber($kasir->phone) : null,
                    'level' => $kasir->level,
                    'status' => $kasir->status,
                    'display_name' => $kasir->username
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Data kasir berhasil diambil',
                'data' => $formattedKasir,
                'total' => $formattedKasir->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Get Kasir for Laporan Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET ALL KASIR - FIXED
     */
    public function getAllKasir(Request $request)
    {
        try {
            $kasirList = DB::table('admin')
                ->select('id', 'username', 'email', 'phone', 'level', 'status', 'gambar')
                ->where('level', 'kasir')
                ->orderBy('username', 'asc')
                ->get();

            $kasirList = $kasirList->map(function($kasir) {
                $kasir->phone_masked = $kasir->phone ? $this->maskPhoneNumber($kasir->phone) : null;
                return $kasir;
            });

            return response()->json([
                'success' => true,
                'message' => 'Data kasir berhasil diambil',
                'data' => $kasirList,
                'total' => $kasirList->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Get All Kasir Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * SEND OTP (Proxy to OTPController)
     */
    public function sendOTP(Request $request)
    {
        $otpController = new OTPController();
        return $otpController->sendOTP($request);
    }

    /**
     * VERIFY OTP (Proxy to OTPController)
     */
    public function verifyOTP(Request $request)
    {
        $otpController = new OTPController();
        return $otpController->verifyOTP($request);
    }

    /**
     * UPDATE PHONE (Proxy to OTPController)
     */
    public function updatePhone(Request $request)
    {
        $otpController = new OTPController();
        return $otpController->updatePhone($request);
    }

    /**
     * CHECK PHONE VERIFICATION (Proxy to OTPController)
     */
    public function checkPhoneVerification(Request $request)
    {
        $otpController = new OTPController();
        return $otpController->checkVerificationStatus($request);
    }

    // ================================
    // HELPER FUNCTIONS
    // ================================

    private function canEditAdmin($currentLevel, $currentId, $targetAdmin)
    {
        if (!$targetAdmin) return false;

        $currentId = (int) $currentId;
        $targetId = (int) $targetAdmin->id;

        if ($currentLevel === 'super_admin') {
            return $targetAdmin->level === 'kasir' || $targetId === $currentId;
        }
        else if ($currentLevel === 'kasir') {
            return $targetId === $currentId;
        }

        return false;
    }

    private function canDeleteAdmin($currentLevel, $currentId, $targetAdmin)
    {
        if (!$targetAdmin) return false;

        $currentId = (int) $currentId;
        $targetId = (int) $targetAdmin->id;

        if ($targetId === $currentId) return false;

        if ($currentLevel === 'kasir') return false;
        
        if ($currentLevel === 'super_admin') {
            return $targetAdmin->level === 'kasir';
        }

        return false;
    }

    private function canToggleStatus($currentLevel, $currentId, $targetAdmin)
    {
        if (!$targetAdmin) return false;

        $currentId = (int) $currentId;
        $targetId = (int) $targetAdmin->id;

        if ($targetId === $currentId) return false;

        if ($currentLevel === 'kasir') return false;
        
        if ($currentLevel === 'super_admin') {
            return $targetAdmin->level === 'kasir';
        }

        return false;
    }

    private function canResetPassword($currentLevel, $currentId, $targetAdmin)
    {
        if (!$targetAdmin) return false;

        $currentId = (int) $currentId;
        $targetId = (int) $targetAdmin->id;

        if ($targetId === $currentId) return false;

        if ($currentLevel === 'super_admin') {
            return $targetAdmin->level === 'kasir';
        }

        return false;
    }

    private function canVerifyPhone($currentLevel, $currentId, $targetAdmin)
    {
        if (!$targetAdmin) return false;

        $currentId = (int) $currentId;
        $targetId = (int) $targetAdmin->id;

        return $targetId === $currentId;
    }

    private function formatPhoneNumber($phone)
    {
        if (!$phone) return null;
        
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (substr($phone, 0, 2) === '62') {
            return $phone;
        }
        
        if (substr($phone, 0, 1) === '0') {
            return '62' . substr($phone, 1);
        }
        
        if (substr($phone, 0, 1) === '8') {
            return '62' . $phone;
        }
        
        return $phone;
    }

    private function maskPhoneNumber($phone)
    {
        if (!$phone) return null;
        
        if (strlen($phone) <= 6) {
            return substr($phone, 0, 2) . '****' . substr($phone, -2);
        }
        
        $first = substr($phone, 0, 4);
        $last = substr($phone, -3);
        $masked = str_repeat('*', strlen($phone) - 7);
        
        return $first . $masked . $last;
    }
}