<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Storage extends Model
{
    protected $fillable = ['name', 'code', 'type', 'address', 'tlp'];

    // TAMBAHKAN FUNGSI INI
    public function stocks()
    {
        return $this->hasMany(Stock::class, 'storage_id');
    }
}