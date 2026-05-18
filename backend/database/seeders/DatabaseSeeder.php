<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Users
        $admin = User::create([
            'name' => 'Admin Owner',
            'email' => 'tarekegnwalle28@gmail.com',
            'phone' => '0919980619, 0928437826',
            'role' => 'admin',
            'avatar' => null,
            'status' => 'active',
            'password' => bcrypt('password'),
        ]);

        $seller1 = User::create([
            'name' => 'Almaz Abebe',
            'email' => 'almaz@ads.com',
            'phone' => '0911556677',
            'role' => 'user',
            'avatar' => null,
            'status' => 'active',
            'password' => bcrypt('password'),
        ]);

        $seller2 = User::create([
            'name' => 'Kebede Kassahun',
            'email' => 'kebede@ads.com',
            'phone' => '0912112233',
            'role' => 'user',
            'avatar' => null,
            'status' => 'active',
            'password' => bcrypt('password'),
        ]);

        // 2. Create Categories
        $categoriesData = [
            ['name' => 'Vehicles', 'slug' => 'vehicles', 'icon' => 'Car'],
            ['name' => 'Real Estate', 'slug' => 'real-estate', 'icon' => 'Home'],
            ['name' => 'Jobs', 'slug' => 'jobs', 'icon' => 'Briefcase'],
            ['name' => 'Electronics', 'slug' => 'electronics', 'icon' => 'Laptop'],
            ['name' => 'Services', 'slug' => 'services', 'icon' => 'Wrench'],
            ['name' => 'Fashion & Clothing', 'slug' => 'fashion', 'icon' => 'Shirt'],
            ['name' => 'Agriculture Products', 'slug' => 'agriculture', 'icon' => 'Leaf'],
            ['name' => 'General Items', 'slug' => 'general', 'icon' => 'ShoppingBag'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = \App\Models\Category::create($cat);
        }

        // 3. Create Sample Ads
        $ads = [
            [
                'user_id' => $seller1->id,
                'category_id' => $categories['vehicles']->id,
                'title' => 'Toyota Corolla 2018 DX - Clean Condition',
                'slug' => 'toyota-corolla-2018-dx-clean-condition',
                'description' => 'Very clean Toyota Corolla 2018, low mileage, manual transmission. Original paint, standard options. Price is slightly negotiable. Perfect for taxi or personal use.',
                'price' => 2800000.00,
                'is_negotiable' => true,
                'location' => 'Addis Ababa',
                'phone' => '0911556677',
                'email' => 'almaz@ads.com',
                'images' => ['/uploads/sample-corolla.jpg'],
                'status' => 'active',
                'premium_type' => 'featured',
                'views' => 142,
                'specifications' => [
                    'condition' => 'Used - Excellent',
                    'year' => '2018',
                    'transmission' => 'Manual',
                    'fuel_type' => 'Benzene'
                ],
            ],
            [
                'user_id' => $seller2->id,
                'category_id' => $categories['real-estate']->id,
                'title' => 'Luxury Apartment for Sale in Bole',
                'slug' => 'luxury-apartment-for-sale-in-bole',
                'description' => 'Beautiful 3 bedroom, 2 bathroom modern apartment located in the heart of Bole. 150 sq. meters, backup generator, 24/7 security, elevator, secure parking space included.',
                'price' => 18500000.00,
                'is_negotiable' => false,
                'location' => 'Addis Ababa',
                'phone' => '0912112233',
                'email' => 'kebede@ads.com',
                'images' => ['/uploads/sample-bole-apt.jpg'],
                'status' => 'active',
                'premium_type' => 'highlighted',
                'views' => 312,
            ],
            [
                'user_id' => $seller1->id,
                'category_id' => $categories['electronics']->id,
                'title' => 'iPhone 14 Pro Max 256GB - Deep Purple',
                'slug' => 'iphone-14-pro-max-256gb-deep-purple',
                'description' => 'Brand new condition iPhone 14 Pro Max, 256GB, battery health 92%. Comes with original box and cable. No scratch or dents.',
                'price' => 110000.00,
                'is_negotiable' => true,
                'location' => 'Dire Dawa',
                'phone' => '0911556677',
                'email' => 'almaz@ads.com',
                'images' => ['/uploads/sample-iphone.jpg'],
                'status' => 'active',
                'premium_type' => 'free',
                'views' => 95,
                'specifications' => [
                    'condition' => 'Used - Like New',
                    'storage' => '256GB',
                    'ram' => '6GB',
                    'sim' => 'Dual Sim'
                ],
            ],
            [
                'user_id' => $seller2->id,
                'category_id' => $categories['jobs']->id,
                'title' => 'Senior Accountant Needed',
                'slug' => 'senior-accountant-needed',
                'description' => 'A reputable trading company is looking for a Senior Accountant with 5+ years of experience. Must know Peachtree/QuickBooks, taxation, and international trade accounting. Salary negotiable.',
                'price' => null,
                'is_negotiable' => true,
                'location' => 'Hawassa',
                'phone' => '0912112233',
                'email' => 'jobs@trading.et',
                'images' => [],
                'status' => 'active',
                'premium_type' => 'free',
                'views' => 64,
            ],
            [
                'user_id' => $seller1->id,
                'category_id' => $categories['agriculture']->id,
                'title' => 'Export Quality Teff (White / Magna)',
                'slug' => 'export-quality-teff-white-magna',
                'description' => 'High quality organic Teff from Gojjam, freshly harvested. We supply both wholesale and retail. Minimum order 5 quintals. Delivery arranged inside Addis Ababa.',
                'price' => 12500.00,
                'is_negotiable' => false,
                'location' => 'Bahir Dar',
                'phone' => '0911556677',
                'email' => 'almaz@ads.com',
                'images' => ['/uploads/sample-teff.jpg'],
                'status' => 'active',
                'premium_type' => 'featured',
                'views' => 84,
            ],
            [
                'user_id' => $seller2->id,
                'category_id' => $categories['vehicles']->id,
                'title' => 'Suzuki Swift 2021 Automatic',
                'slug' => 'suzuki-swift-2021-automatic',
                'description' => 'Excellent fuel efficiency Suzuki Swift, 2021 model, automatic transmission. Only 22,000 km driven, first owner, bought brand new from dealer.',
                'price' => 1950000.00,
                'is_negotiable' => true,
                'location' => 'Adama',
                'phone' => '0912112233',
                'email' => 'kebede@ads.com',
                'images' => ['/uploads/sample-swift.jpg'],
                'status' => 'active',
                'premium_type' => 'free',
                'views' => 110,
                'specifications' => [
                    'condition' => 'Used - Excellent',
                    'year' => '2021',
                    'transmission' => 'Automatic',
                    'fuel_type' => 'Benzene'
                ],
            ],
        ];

        foreach ($ads as $ad) {
            \App\Models\Ad::create($ad);
        }
    }
}
