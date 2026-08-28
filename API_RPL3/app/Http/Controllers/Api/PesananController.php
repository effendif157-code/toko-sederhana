<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Produk;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function index()
    {
        try {

            $pesanan = Pesanan::with([
                'pelanggan',
                'produk',
            ])->orderBy('id')->get();

            return response()->json([
                'status'  => true,
                'message' => 'Data pesanan berhasil diambil.',
                'data'    => $pesanan,
            ], 200);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }

    public function store(Request $request)
    {
        try {

            $validated = $request->validate([
                'id_pelanggan'      => 'required|exists:pelanggans,id',
                'tanggal'           => 'required|date',
                'status'            => 'sometimes|in:menunggu,diproses,selesai,dibatalkan',
                'items'             => 'required|array',
                'items.*.id_produk' => 'required|distinct|exists:produks,id',
                'items.*.jumlah'    => 'required|integer|min:1',
            ]);

            $pesanan = DB::transaction(function () use ($validated) {
                $pesanan = new Pesanan;

                $pesanan->id_pelanggan = $validated['id_pelanggan'];
                $pesanan->tanggal = $validated['tanggal'];
                $pesanan->status = $validated['status'] ?? 'menunggu';
                $pesanan->save();

                $produk = [];
                foreach ($validated['items'] as $item) {
                    $produkModel = Produk::whereKey($item['id_produk'])->lockForUpdate()->first();

                    if ($produkModel->stok < $item['jumlah']) {
                        throw ValidationException::withMessages([
                            'items' => "Stok produk {$produkModel->nama_barang} tidak mencukupi.",
                        ]);
                    }

                    $produkModel->decrement('stok', $item['jumlah']);
                    $produk[$item['id_produk']] = ['jumlah' => $item['jumlah']];
                }
                $pesanan->produk()->attach($produk);

                return $pesanan;
            });

            return response()->json([
                'status'  => true,
                'message' => 'Pesanan berhasil ditambahkan.',
                'data'    => $pesanan->load(
                    'pelanggan',
                    'produk'
                ),
            ], 201);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }

    public function show($id)
    {
        try {

            $pesanan = Pesanan::with([
                'pelanggan',
                'produk',
            ])->find($id);

            if (! $pesanan) {

                return response()->json([
                    'status'  => false,
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);

            }

            return response()->json([
                'status' => true,
                'data'   => $pesanan,
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }

    public function update(Request $request, $id)
    {
        try {

            if (! Pesanan::whereKey($id)->exists()) {

                return response()->json([
                    'status'  => false,
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);

            }

            $validated = $request->validate([
                'id_pelanggan'      => 'required|exists:pelanggans,id',
                'tanggal'           => 'required|date',
                'status'            => 'sometimes|in:menunggu,diproses,selesai,dibatalkan',
                'items'             => 'required|array',
                'items.*.id_produk' => 'required|distinct|exists:produks,id',
                'items.*.jumlah'    => 'required|integer|min:1',
            ]);

            $pesanan = DB::transaction(function () use ($id, $validated) {
                $pesanan = Pesanan::with('produk')->whereKey($id)->lockForUpdate()->firstOrFail();
                $produkLama = $pesanan->produk->keyBy('id');

                foreach ($produkLama as $produkModel) {
                    $produkModel->lockForUpdate()->increment('stok', $produkModel->pivot->jumlah);
                }

                $produk = [];
                foreach ($validated['items'] as $item) {
                    $produkModel = Produk::whereKey($item['id_produk'])->lockForUpdate()->first();

                    if ($produkModel->stok < $item['jumlah']) {
                        throw ValidationException::withMessages([
                            'items' => "Stok produk {$produkModel->nama_barang} tidak mencukupi.",
                        ]);
                    }

                    $produkModel->decrement('stok', $item['jumlah']);
                    $produk[$item['id_produk']] = ['jumlah' => $item['jumlah']];
                }

                $pesanan->id_pelanggan = $validated['id_pelanggan'];
                $pesanan->tanggal = $validated['tanggal'];
                $pesanan->status = $validated['status'] ?? $pesanan->status;
                $pesanan->save();
                $pesanan->produk()->sync($produk);

                return $pesanan;
            });

            return response()->json([
                'status'  => true,
                'message' => 'Pesanan berhasil diperbarui.',
                'data'    => $pesanan->load(
                    'pelanggan',
                    'produk'
                ),
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }

    public function destroy($id)
    {
        try {

            $pesanan = Pesanan::find($id);

            if (! $pesanan) {

                return response()->json([
                    'status'  => false,
                    'message' => 'Pesanan tidak ditemukan.',
                ], 404);

            }

            DB::transaction(function () use ($pesanan) {
                $pesanan->load('produk');
                foreach ($pesanan->produk as $produkModel) {
                    $produkModel->lockForUpdate()->increment('stok', $produkModel->pivot->jumlah);
                }
                $pesanan->produk()->detach();
                $pesanan->delete();
            });

            return response()->json([
                'status'  => true,
                'message' => 'Pesanan berhasil dihapus.',
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);

        }
    }
}
