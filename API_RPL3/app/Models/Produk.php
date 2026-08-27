<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    protected $fillable = [
        'nama_barang', 'harga_barang', 'deskripsi', 'stok', 'id_kategori',
    ];
    public $timestamps = true;

    // belongsTo: satu produk HANYA punya SATU kategori
    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', );
    }

    // belongsToMany: banyak produk bisa punya BANYAK (item produk)
    // melalu table 'detail_pesanan' dan fk id_produk sebagai acuan pertama dan
    // fk id_pesanan sebagai acuan kedua yang ada di table pivot detail_pesanan
    public function pesanan()
    {
        return $this->belongsToMany(
            Pesanan::class,
            'detail_pesanan',
            'id_produk',
            'id_pesanan'
        )->withPivot('jumlah');
    }
}
