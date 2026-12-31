<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananItem extends Model
{
    public $timestamps = false;

    protected $table = 'pesanan_item';

    protected $fillable = ['pesanan_id', 'menu_id', 'nama_menu', 'opsi', 'harga', 'jumlah', 'subtotal', 'kunci', 'potong_stok'];

    protected function casts(): array
    {
        return ['potong_stok' => 'boolean'];
    }
}
