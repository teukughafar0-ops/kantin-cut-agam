<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KiosJadwal extends Model
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public $timestamps = false;

    protected $table = 'kios_jadwal';

    protected $fillable = ['kios_id', 'hari', 'buka', 'tutup'];
}
