<html>
    <head>
        <title>Produk</title>
        <head>
        <body>
            <h1>Daftar Produk</h1>
            @foreach ($produk as $item)
                    <h2>{{ $item->nama_barang }}</h2>
                    <p>Price: {{ $item->harga_barang }}</p>
                    <p>Category: {{ $item->kategori->nama_kategori }}</p>
                    <hr>
            @endforeach
        </body>
    </head>
</html>