<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['tanggal' => 'datetime'];

    public function pelanggan()
    {
        return $this->belongsTo(AkunPelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function rekening()
    {
        return $this->belongsTo(RekeningPembayaran::class, 'id_rekening', 'id_rekening');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function item()
    {
        return $this->hasMany(ItemPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function bukti()
    {
        return $this->hasOne(BuktiTransfer::class, 'id_pesanan', 'id_pesanan');
    }
}
