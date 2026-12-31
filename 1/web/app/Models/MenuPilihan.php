<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuPilihan extends Model
{
    public $timestamps = false;

    protected $table = 'menu_pilihan';

    protected $fillable = ['grup_id', 'nama', 'harga', 'tersedia'];

    protected $attributes = ['harga' => 0, 'tersedia' => true];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'tersedia' => 'boolean'];
    }

    public function grup(): BelongsTo
    {
        return $this->belongsTo(MenuGrup::class, 'grup_id');
    }
}
