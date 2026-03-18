<?php
// app/Models/Admin.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $table = 'admin';
    protected $primaryKey = 'id';
    public $timestamps = true;
    
    protected $fillable = [
        'email', 'phone', 'username', 'password', 'level', 
        'gambar', 'status', 'login_attemps', 'last_login'
    ];

    protected $casts = [
        'login_attemps' => 'integer',
        'last_login' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $hidden = ['password'];

    public function getEmailMaskedAttribute()
    {
        if (!$this->email) return null;
        $parts = explode('@', $this->email);
        $name = $parts[0];
        $domain = $parts[1] ?? '';
        $maskedName = substr($name, 0, 2) . str_repeat('*', strlen($name) - 2);
        return $maskedName . '@' . $domain;
    }

    public function isSuperAdmin()
    {
        return $this->level === 'super_admin';
    }

    public function isKasir()
    {
        return $this->level === 'kasir';
    }

    public function isActive()
    {
        return $this->status === 'on';
    }

    public function isBlocked()
    {
        return $this->status === 'blokir';
    }
}