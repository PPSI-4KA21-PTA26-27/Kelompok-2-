<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekeningPembayaran extends Model
{
    protected $table = 'rekening_pembayaran';
    protected $primaryKey = 'id_rekening';
    public $timestamps = false;
    protected $guarded = [];
}
