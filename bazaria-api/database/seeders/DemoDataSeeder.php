<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Category;
use App\Models\Product;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            User::firstOrCreate(
                ['email' => 'buyer@example.com'],
                [
                    'first_name' => 'Buyer',
                    'last_name'  => 'Demo',
                    'password'   => Hash::make('password'),
                    'role'       => 'buyer',
                    'status'     => 'active',
                ]
            );


            $vendorUser = User::firstOrCreate(
                ['email' => 'vendor@example.com'],
                [
                    'first_name' => 'Vendor',
                    'last_name'  => 'Demo',
                    'password'   => Hash::make('password'),
                    'role'       => 'vendor',
                    'status'     => 'active',
                ]
            );


            $vendor = Vendor::updateOrCreate(
                ['user_id' => $vendorUser->id],
                [
                    'shop_name'        => 'Demo Shop',
                    'shop_slug'        => 'demo-shop',
                    'shop_description' => 'Demo vendor for seeding.',
                    'business_email'   => 'vendor@example.com',
                    'business_phone'   => '0600000000',
                    'business_address' => 'Al Hoceima, Morocco',
                    'status'           => 'approved',
                    'commission_rate'  => 10.00,
                    'approved_at'      => Carbon::now(),
                ]
            );


            $cat = Category::updateOrCreate(
                ['slug' => 'handmade'],
                [
                    'name'       => 'Handmade',
                    'description'=> 'Handmade items',
                    'image'      => null,
                    'parent_id'  => null,
                    'sort_order' => 0,
                    'is_active'  => true,
                ]
            );



        });
    }
}
