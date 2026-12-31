<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (filled(env('ADMIN_EMAIL')) && filled(env('ADMIN_PASSWORD'))) {
                User::firstOrCreate(
                    ['email' => env('ADMIN_EMAIL')],
                    ['name' => 'Admin Kantin Nav', 'password' => env('ADMIN_PASSWORD')]
                );
            }

            $categories = [];
            foreach ([
                ['mi-instan', 'Mi Instan', 'bi-cup-hot'],
                ['telur', 'Telur', 'bi-egg'],
                ['camilan', 'Camilan', 'bi-cookie'],
                ['kopi-minuman', 'Kopi & Minuman', 'bi-cup-straw'],
            ] as $index => [$slug, $name, $icon]) {
                $categories[$slug] = Category::firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'icon' => $icon, 'sort_order' => $index + 1]
                );
            }

            // Katalog Kantin Nav Kost. Harga yang dicantumkan adalah harga jual.
            $catalog = [
                ['telur-ayam', 'Telur Ayam', 'telur', 2000, 'per butir'],
                ['mie-sedaap-goreng', 'Mie Sedaap Goreng', 'mi-instan', 3500, 'per bungkus'],
                ['mie-sedaap-korean-spicy', 'Mie Sedaap Korean Spicy', 'mi-instan', 3500, 'per bungkus'],
                ['mie-sedaap-soto', 'Mie Sedaap Soto', 'mi-instan', 3500, 'per bungkus'],
                ['sosis-vigo', 'Sosis Vigo', 'camilan', 2000, 'dapat 3'],
                ['momogi', 'Momogi Roasted Corn', 'camilan', 2000, 'dapat 3'],
                ['superstar-wafer', 'Superstar Wafer Full Chocolate', 'camilan', 1500, null],
                ['chocolatos-wafer-roll', 'Chocolatos Wafer Roll Cokelat Mede', 'camilan', 1500, null],
                ['nabati-rolls', 'Nabati Rolls Keju', 'camilan', 2000, 'dapat 3'],
                ['better', 'Better Biskuit Cokelat', 'camilan', 1500, null],
                ['kacang-atom', 'Kacang Atom', 'camilan', 1000, null],
                ['mi-kriuk', 'Mi Kriuk / Mi Gemez', 'camilan', 1500, null],
                ['usus-krispi', 'Usus Krispi', 'camilan', 2500, null],
                ['kapal-api-kopi-susu', 'Kapal Api Kopi + Susu', 'kopi-minuman', 2500, null],
                ['beng-beng-drink', 'Beng-Beng Drink', 'kopi-minuman', 2500, null],
                ['indocafe-coffeemix', 'Indocafe Coffeemix', 'kopi-minuman', 2500, null],
                ['tora-creamy-latte', 'Tora Creamy Latte', 'kopi-minuman', 2500, null],
                ['top-coffee-gula-aren', 'Top Coffee Gula Aren', 'kopi-minuman', 2500, null],
                ['milo-sachet', 'Milo Sachet', 'kopi-minuman', 2500, null],
                ['good-day-cappuccino', 'Good Day Cappuccino', 'kopi-minuman', 3000, null],
            ];

            $slugs = collect($catalog)->pluck(0)->all();
            Product::whereNotIn('slug', $slugs)->update(['is_active' => false]);

            $googleImages = [
                'telur-ayam' => 'https://down-id.img.susercontent.com/file/sg-11134201-7ra26-mbkow5uwoevqce',
                'mie-sedaap-korean-spicy' => 'https://www.misedaapusa.com/cdn/shop/files/Mi_sedaap_new_product_thumbnail_2025-06.png?v=1743059137',
                'sosis-vigo' => 'https://down-id.img.susercontent.com/file/753621bdbd931bbab433b88721b9ba85',
                'momogi' => 'https://arti-assets.sgp1.cdn.digitaloceanspaces.com/megaswalayan/products/b2fe1606-4d69-413a-abfe-ffac8311132e.jpg',
                'superstar-wafer' => 'https://i.gojekapi.com/darkroom/gomart-public-production/v2/images/public/images/947e44c8-36de-4fdd-842e-f9b59f7cb515_Superstar-Wafer-Full-Coklat-75-g.jpg',
                'chocolatos-wafer-roll' => 'https://down-id.img.susercontent.com/file/id-11134207-822wo-monhgwci720w35',
                'nabati-rolls' => 'https://www.static-src.com/wcsstore/Indraprastha/images/catalog/full/105/MTA-46384827/nabati_nabati-rolls-roll-cheese-wafer-stick-richeese-37g_full01.jpg',
                'better' => 'https://down-id.img.susercontent.com/file/id-11134207-7rash-m4on9fdlzija62',
                'usus-krispi' => 'https://down-id.img.susercontent.com/file/id-11134207-7r98s-lpq78cedz9vz66',
                'kapal-api-kopi-susu' => 'https://secangkirsemangat.id/storage/products/177/01JD91EN6VR2F86S3BWKXGX9FP.jpg',
                'indocafe-coffeemix' => 'https://down-id.img.susercontent.com/file/45d407ab15eb0c8e3457612202753908',
                'kacang-atom' => 'https://down-id.img.susercontent.com/file/6518bb036e0c7dc96fe9b60c884f249b',
                'beng-beng-drink' => 'https://down-id.img.susercontent.com/file/id-11134207-7rbkb-m7t9ismizlaocf',
                'top-coffee-gula-aren' => 'https://www.malvarmarketing.com/sites/default/files/products/8998866619448.png',
                'tora-creamy-latte' => 'https://down-id.img.susercontent.com/file/45d2cb6ec78ca0237429e7fd6794782d',
                'milo-sachet' => 'https://down-id.img.susercontent.com/file/id-11134207-7r98z-lnbo3wq4s7rq3c',
                'good-day-cappuccino' => 'https://down-id.img.susercontent.com/file/id-11134207-82251-mhxgvxpxoidh49',
            ];
            $localFallbackImages = [
                'mie-sedaap-goreng' => 'images/products/mie-sedaap-goreng.svg',
                'mie-sedaap-soto' => 'images/products/mie-sedaap-kuah.svg',
                'sosis-vigo' => 'images/products/default.svg',
                'kacang-atom' => 'images/products/default.svg',
                'mi-kriuk' => 'images/products/mie-goreng.svg',
                'beng-beng-drink' => 'images/products/chocolatos.svg',
                'tora-creamy-latte' => 'images/products/kopi-susu.svg',
            ];

            foreach ($catalog as [$slug, $name, $category, $price, $note]) {
                $product = Product::firstOrNew(['slug' => $slug]);
                $product->fill([
                    'name' => $name,
                    'category_id' => $categories[$category]->id,
                    'image' => $googleImages[$slug] ?? $localFallbackImages[$slug] ?? 'images/products/default.svg',
                    'selling_price' => $price,
                    'is_active' => true,
                ]);
                if (! $product->exists) {
                    $product->fill(['cost_price' => 0, 'stock' => 30, 'low_stock_threshold' => 5]);
                }
                $product->save();
            }
        });
    }
}
