<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'tanggal_pembelian',
        'total_harga',
        'fid_admin',
        'fid_produk',
        'detail',
        'total_keuntungan'
    ];

    protected $casts = [
        'tanggal_pembelian' => 'date',
        'total_harga' => 'decimal:2',
        'total_keuntungan' => 'decimal:2'
    ];

    // Relasi ke admin (kasir)
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'fid_admin', 'id_admin');
    }

    // Relasi ke produk
    public function produk()
    {
        return $this->belongsTo(Produk::class, 'fid_produk', 'id_produk');
    }
}