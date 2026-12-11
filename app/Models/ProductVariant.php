<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = ['product_id', 'flavor', 'price', 'stock', 'image'];

    // Harga yang dipakai untuk rasa ini: harga rasa kalau diisi, kalau tidak harga dasar produk
    public function unitPrice(): int
    {
        return (int) ($this->price ?? $this->product->price);
    }

    protected $appends = ['image_url'];

    // Alamat lengkap foto rasa (null kalau belum ada).
    // Foto unggahan admin ada di storage ("variants/..."), foto lama ada di folder public (misalnya "images/...").
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->image) {
                return null;
            }

            if (str_starts_with($this->image, 'http')) {
                return $this->image;
            }

            if (str_starts_with($this->image, 'variants/') || str_starts_with($this->image, 'products/')) {
                return asset('storage/' . $this->image);
            }

            return asset($this->image);
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}