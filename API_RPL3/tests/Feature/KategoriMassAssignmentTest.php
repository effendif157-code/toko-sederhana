<?php

namespace Tests\Feature;

use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriMassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_kategori_can_be_created_with_name_and_description(): void
    {
        Kategori::create([
            'nama_kategori' => 'Elektronik',
            'deskripsi' => 'Barang elektronik',
        ]);

        $this->assertDatabaseHas('kategori', [
            'nama_kategori' => 'Elektronik',
            'deskripsi' => 'Barang elektronik',
        ]);
    }
}
