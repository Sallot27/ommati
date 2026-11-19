<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuranBookmark extends Model
{
    protected $fillable = ['user_id', 'surah', 'ayah', 'note'];

    protected function casts(): array
    {
        return ['surah' => 'integer', 'ayah' => 'integer'];
    }

    public function key(): string
    {
        return "{$this->surah}:{$this->ayah}";
    }
}
