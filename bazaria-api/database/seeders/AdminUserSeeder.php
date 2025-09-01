<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
      $data = [
            'first_name' => env('ADMIN_FIRST_NAME', 'Super'),
            'last_name'  => env('ADMIN_LAST_NAME', 'Admin'),
            'email'      => env('ADMIN_EMAIL', 'admin@example.com'),
            'password'   => Hash::make(env('ADMIN_PASSWORD', 'admin123456')),
            'phone'      => env('ADMIN_PHONE', '0612345678'),
            'avatar'     => null,
            'role'       => 'admin',
            'status'     => 'active',
        ];

        $user = User::updateOrCreate(['email' => $data['email']], $data);

        if (method_exists($user, 'createToken')) {
            $token = $user->createToken('admin-seeder')->plainTextToken;
            $this->command?->info("Admin: {$user->email}");
            $this->command?->warn("Sanctum token: {$token}");
        } else {
            $this->command?->info("Admin: {$user->email}");
        }
    }
}
