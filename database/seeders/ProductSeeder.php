<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Setiap rasa: 'Nama rasa' => [stok, harga rasa (null = pakai harga dasar produk), foto]
        // Foto ada di folder public/images
        $data = [
            'Makaroni Spiral' => [
                [
                    'Makaroni Spiral',
                    'Makaroni spiral renyah siap makan dengan berbagai pilihan rasa.',
                    12000, // harga dasar
                    150,   // berat (gram)
                    [
                        'Asin Gurih'  => [50, null,  'images/spiral/Asin Gurih spiral.png'],
                        'BBQ'         => [40, null,  'images/spiral/bbq spiral.png'],
                        'Pedas'       => [40, 13000, 'images/spiral/pedas spiral.png'],
                        'Rumput Laut' => [30, 13000, 'images/spiral/rumputlaut spri.png'],
                        'Jagung Bakar' => [35, 13000, 'images/spiral/spiral jagugbakar.png'],
                        'Extra Pedas' => [25, 14000, 'images/spiral/spiarl extra.png'],
                    ],
                ],
            ],
            'Makaroni Bantet' => [
                [
                    'Makaroni Bantet',
                    'Makaroni bantet tebal, gurih, dan renyah.',
                    15000,
                    200,
                    [
                        'Original'          => [40, null,  'images/bantet/bantet ori.png'],
                        'Pedas Daun Jeruk'  => [30, 16000, 'images/bantet/bantet pedas-daunjeruk.png'],
                        'Extra Pedas'       => [20, 17000, 'images/bantet/bantet extra pedas.png'],
                    ],
                ],
            ],
            'Makaroni Cikruh' => [
                [
                    'Makaroni Cikruh',
                    'Makaroni cikruh dengan bumbu yang meresap sampai ke dalam.',
                    14000,
                    200,
                    [
                        'Original'                => [40, null,  'images/cikruh/Cikruh Original.png'],
                        'Pedas Daun Jeruk'        => [30, 15000, 'images/cikruh/cikruh Pedas Daun Jeruk.png'],
                        'Extra Pedas Daun Jeruk'  => [20, 16000, 'images/cikruh/Cikruh Extra Pedas Daun Jeruk.png'],
                    ],
                ],
            ],
        ];

        // Foto utama tiap produk (dipakai kalau sebuah rasa belum punya foto sendiri)
        $productImages = [
            'Makaroni Spiral' => 'images/spiral/Asin Gurih spiral.png',
            'Makaroni Bantet' => 'images/bantet/bantet ori.png',
            'Makaroni Cikruh' => 'images/cikruh/Cikruh Original.png',
        ];

        foreach ($data as $categoryName => $products) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($products as [$name, $description, $price, $weight, $flavors]) {
                $product = Product::updateOrCreate(
                    ['name' => $name],
                    [
                        'category_id' => $category->id,
                        'description' => $description,
                        'price'       => $price,
                        'weight'      => $weight,
                        'image'       => $productImages[$name] ?? null,
                    ]
                );

                foreach ($flavors as $flavor => [$stock, $flavorPrice, $image]) {
                    $product->variants()->updateOrCreate(
                        ['flavor' => $flavor],
                        ['stock' => $stock, 'price' => $flavorPrice, 'image' => $image]
                    );
                }
            }
        }
    }
}