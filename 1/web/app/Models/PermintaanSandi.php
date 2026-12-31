<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermintaanSandi extends Model
{
    protected $table = 'permintaan_sandi';

    protected $fillable = ['user_id'];
}
