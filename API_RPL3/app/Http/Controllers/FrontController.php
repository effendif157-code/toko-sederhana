<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;

class FrontController extends Controller
{
    public function index()
    {
        $produk = Produk::with('kategori')->orderBy('id')->get();
      
        return view('front.index', compact('produk'));
    }
}
