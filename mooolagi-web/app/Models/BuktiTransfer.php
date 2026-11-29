<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuktiTransfer extends Model
{
    protected $table = 'bukti_transfer';
    protected $primaryKey = 'id_bukti';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['tanggal_unggah' => 'datetime', 'tanggal_validasi' => 'datetime'];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }
}
