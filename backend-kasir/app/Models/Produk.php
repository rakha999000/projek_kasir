<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    use HasFactory;

    protected $table = 'produk';
    protected $primaryKey = 'id_produk';

    protected $fillable = [
        'nama_produk',
        'stok',
        'modal',
        'harga_jual',
        'keuntungan',
        'fid_kategori',
        'gambar',
        'deskripsi',
        'ketersediaan',
        'estimasi'
    ];

    protected $casts = [
        'stok' => 'integer',
        'modal' => 'decimal:2',
        'harga_jual' => 'decimal:2',
        'keuntungan' => 'decimal:2'
    ];

    // Relasi ke kategori
    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'fid_kategori', 'id');
    }
}