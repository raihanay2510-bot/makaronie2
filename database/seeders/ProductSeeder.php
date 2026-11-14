<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Makaroni Spiral' => [
                ['Makaroni Spiral Original', 'Makaroni spiral renyah siap makan.', 12000, 150, ['Original' => 50, 'Balado' => 40, 'Keju' => 30]],
                ['Makaroni Spiral Pedas', 'Makaroni spiral dengan bumbu pedas.', 13000, 150, ['Pedas Daun Jeruk' => 25, 'Barbeque' => 35]],
            ],
            'Makaroni Bantet' => [
                ['Makaroni Bantet Gurih', 'Makaroni bantet tebal dan gurih.', 15000, 200, ['Original' => 40, 'Keju' => 20, 'Balado' => 30]],
            ],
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
                    ]
                );

                foreach ($flavors as $flavor => $stock) {
                    $product->variants()->updateOrCreate(
                        ['flavor' => $flavor],
                        ['stock' => $stock]
                    );
                }
            }
        }
    }
}