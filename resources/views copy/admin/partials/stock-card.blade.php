<div class="stock-card">
    <h3>{{ $product->variant }}</h3>

    <div class="stock-info">
        <p><strong>Stok Tersedia:</strong> {{ $product->stock }} buah</p>
        <p><strong>Sudah Terjual:</strong> {{ $product->sold }} buah</p>
        <p><strong>Harga:</strong> Rp{{ number_format($product->price, 0, ',', '.') }}</p>
    </div>

    <form class="stock-form"
          action="{{ route('admin.products.updateStock', $product->id) }}"
          method="POST">
        @csrf
        @method('PATCH')

        <input type="number" name="stock" min="0"
               value="{{ $product->stock }}" required>

        <button type="submit">Simpan Stok</button>
    </form>
</div>