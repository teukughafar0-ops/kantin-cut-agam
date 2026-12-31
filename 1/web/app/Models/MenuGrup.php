<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kelompok pilihan sebuah menu, contoh "Level pedas" atau "Tambahan". */
class MenuGrup extends Model
{
    public $timestamps = false;

    protected $table = 'menu_grup';

    protected $fillable = ['menu_id', 'nama', 'jenis'];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function pilihan(): HasMany
    {
        return $this->hasMany(MenuPilihan::class, 'grup_id')->orderBy('id');
    }
}
