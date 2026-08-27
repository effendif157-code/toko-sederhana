<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $fillable = ['nama_kategori'];
    public $timestamps  = true;

    // Satu kategori bisa punya banyak produk
    public function produk()
    {
        return $this->hasMany(Produk::class, 'id_kategori');
    }
}
